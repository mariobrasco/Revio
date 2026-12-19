const {onSchedule} = require('firebase-functions/v2/scheduler');
const {initializeApp} = require('firebase-admin/app');
const {getFirestore,FieldValue} = require('firebase-admin/firestore');
const WEEK = 7 * 86400000;
// Use the newer timestamp so a resubmission cannot inherit an earlier deadline.
function due(id, project, report, now) {
  if (!project || !report || project.project_status !== 'Pending Validation' ||
      project.bounty_status !== 'Locked' || project.payout_retry_pending ||
      project.deleted_at || project.dispute_reason && !project.dispute_resolution ||
      report.project_id !== id || report.review_status !== 'Submitted' ||
      !report.expert_id || report.expert_id !== (project.expert_id || project.approved_expert_id) ||
      project.developer_id !== report.developer_id || !Number.isSafeInteger(project.bounty_amount) ||
      project.bounty_amount < 50000) return false;
  const start = report.submit_date?.toMillis?.();
  return Number.isFinite(start) && start > 0 &&
      now >= Math.max(start, project.review_submitted_at?.toMillis?.() || 0) + WEEK;
}

initializeApp();
const db = getFirestore();

async function release(ref) {
  return db.runTransaction(async tx => {
    const p = (await tx.get(ref)).data();
    if (!p || p.project_status !== 'Pending Validation' || p.bounty_status !== 'Locked') return;
    const rows = await tx.get(db.collection('review_results').where('project_id','==',ref.id));
    const reports = rows.docs.filter(d => d.data().review_status === 'Submitted' &&
        d.data().expert_id === (p.expert_id || p.approved_expert_id));
    if (reports.length !== 1) return;
    const review = reports[0];
    if (p.submitted_review_id && p.submitted_review_id !== review.id) return;
    const r = review.data();
    if (!due(ref.id,p,r,Date.now())) return;
    const expert = db.collection('users').doc(r.expert_id);
    const user = (await tx.get(expert)).data();
    if (!user || user.role !== 'Expert' || user.account_status !== 'Active') return;
    const fee = Math.round(p.bounty_amount * 0.025);
    const net = p.bounty_amount - fee;
    const stamp = FieldValue.serverTimestamp();
    tx.create(db.collection('transactions').doc('sla_'+ref.id), {
      user_id:expert.id, user_name:user.name || 'Expert', project_id:ref.id,
      transaction_type:'Pencairan Bounty', transaction_status:'Success',
      payment_method:'Escrow SLA 7 hari', amount:net, commission_amount:fee, created_at:stamp
    });
    tx.update(expert,{balance:FieldValue.increment(net)});
    tx.update(review.ref,{review_status:'Validated',validated_at:stamp,validated_date:stamp});
    tx.update(ref,{project_status:'Completed',bounty_status:'Released',commission_amount:fee,
      auto_released:true,released_date:stamp,completed_at:stamp,payout_retry_pending:false});
    for (const uid of [expert.id,p.developer_id]) {
      tx.set(db.collection('notifications').doc(),{user_id:uid,recipient_id:uid,
        title:'Pencairan otomatis',body:'Bounty '+p.title+' dicairkan setelah tujuh hari validasi.',
        is_read:false,created_at:stamp});
    }
  });
}

exports.releaseDueReviews = onSchedule({schedule:'every 15 minutes',timeZone:'Asia/Jakarta',timeoutSeconds:540},async () => {
  const pending = await db.collection('projects').where('project_status','==','Pending Validation').get();
  let failures = 0;
  for (let i=0;i<pending.size;i+=10) {
    await Promise.all(pending.docs.slice(i,i+10).map(async d => {
      try { await release(d.ref); }
      catch(error) { failures++; console.error(d.id,error.message); }
    }));
  }
  if (failures) throw new Error(failures+' proyek gagal diperiksa, coba lagi pada siklus berikut.');
});
