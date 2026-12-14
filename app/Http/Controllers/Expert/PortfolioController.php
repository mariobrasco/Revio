<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Class Diagram: Expert::getPortfolio() & Portfolio Document Management
 */
class PortfolioController extends Controller
{
    public function edit(Request $request): View
    {
        $expert = $request->user();
        $validatedReviews = $expert->getValidatedReviews(true);

        return view('expert.portfolio.edit', [
            'expert' => $expert,
            'validatedReviews' => $validatedReviews,
            'categories' => User::SKILLS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $expert = $request->user();

        $validated = $request->validate([
            'portfolio_headline' => ['nullable', 'string', 'max:140'],
            'portfolio_bio' => ['nullable', 'string', 'max:2000'],
            'portfolio_link' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'skills' => ['required', 'array', 'min:1'],
            'skills.*' => [Rule::in(User::SKILLS)],
            'portfolio_public' => ['nullable', 'boolean'],
            'visible_reviews' => ['nullable', 'array'],
            'visible_reviews.*' => ['integer'],
            'portfolio_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
        ], [
            'skills.required' => 'Pilih minimal satu keahlian',
            'portfolio_link.url' => 'Tautan harus diawali http(s)://',
            'portfolio_pdf.mimes' => 'File lampiran harus berformat PDF',
            'portfolio_pdf.max' => 'Ukuran maksimal PDF adalah 2 MB',
        ]);

        $allReviewIds = $expert->getValidatedReviews(true)->pluck('id')->all();
        $visibleIds = array_map('intval', $validated['visible_reviews'] ?? []);
        $hiddenIds = array_values(array_diff($allReviewIds, $visibleIds));

        $expert->portfolio_headline = $validated['portfolio_headline'] ?? null;
        $expert->portfolio_bio = $validated['portfolio_bio'] ?? null;
        $expert->portfolio_link = $validated['portfolio_link'] ?? null;
        $expert->contact_email = $validated['contact_email'] ?? $expert->email;
        $expert->contact_phone = $validated['contact_phone'] ?? null;
        $expert->skills = $validated['skills'];
        $expert->portfolio_public = $request->boolean('portfolio_public');
        $expert->hidden_review_ids = $hiddenIds;

        if ($request->hasFile('portfolio_pdf')) {
            if ($expert->portfolio_file) {
                Storage::disk('public')->delete($expert->portfolio_file);
            }
            $expert->portfolio_file = $request->file('portfolio_pdf')->store('portfolios', 'public');
            $expert->portfolio_upload_date = now();
        }

        $expert->save();

        return back()->with('toast_ok', 'Portofolio dan preferensi tampilan berhasil disimpan.');
    }

    public function deletePdf(Request $request): RedirectResponse
    {
        $expert = $request->user();
        if ($expert->portfolio_file) {
            Storage::disk('public')->delete($expert->portfolio_file);
            $expert->portfolio_file = null;
            $expert->portfolio_upload_date = null;
            $expert->save();
        }

        return back()->with('toast_ok', 'Lampiran PDF dihapus.');
    }

    /**
     * Public/Authorized Formal Portfolio CV Document View
     * Accessible by Expert owner, Developer reviewing claims, and Subscribed Company (UC-09)
     */
    public function show(Request $request, User $user): View
    {
        if ($user->role !== 'Expert' || $user->account_status === 'Deleted') {
            abort(404);
        }

        $viewer = $request->user();
        $isOwner = $viewer->id === $user->id;

        if ($viewer->role === 'Perusahaan' && ! $viewer->checkSubscription()) {
            abort(403, 'Langganan bulanan aktif diperlukan untuk mengakses portofolio talenta.');
        }

        if (! $user->portfolio_public && ! $isOwner) {
            abort(403, 'Expert ini menyembunyikan portofolionya dari publik.');
        }

        $reviews = $user->getValidatedReviews(false);

        return view('expert.portfolio.show', [
            'expert' => $user,
            'reviews' => $reviews,
            'isOwner' => $isOwner,
        ]);
    }
}
