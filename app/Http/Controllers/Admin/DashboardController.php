<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\Fund;
use App\Models\GalleryItem;
use App\Models\JoinRequest;
use App\Models\Milestone;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Slider;
use App\Models\TeamMember;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $hour     = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $pending      = Donation::where('status', 'pending')->count();
        $newMessages  = ContactMessage::where('status', 'new')->count();
        $newJoins     = JoinRequest::where('status', 'new')->count();
        $verifiedSum  = (int) Donation::where('status', 'verified')->sum('amount');

        $tiles = [
            ['label' => 'Hero slides', 'count' => Slider::count(), 'icon' => 'images', 'route' => 'admin.sliders.index', 'tone' => 'blue', 'sub' => Slider::active()->count() . ' live'],
            ['label' => 'Projects', 'count' => Project::count(), 'icon' => 'hand-holding-heart', 'route' => 'admin.projects.index', 'tone' => 'green', 'sub' => Project::where('status', 'ongoing')->count() . ' ongoing'],
            ['label' => 'Funds', 'count' => Fund::count(), 'icon' => 'piggy-bank', 'route' => 'admin.funds.index', 'tone' => 'red', 'sub' => Fund::active()->count() . ' live'],
            ['label' => 'Gallery photos', 'count' => GalleryItem::count(), 'icon' => 'camera', 'route' => 'admin.gallery.index', 'tone' => 'amber', 'sub' => null],
            ['label' => 'Team', 'count' => TeamMember::count(), 'icon' => 'users', 'route' => 'admin.team.index', 'tone' => 'blue', 'sub' => null],
            ['label' => 'Blog posts', 'count' => Blog::count(), 'icon' => 'pen-nib', 'route' => 'admin.blogs.index', 'tone' => 'green', 'sub' => Blog::published()->count() . ' live'],
            ['label' => 'Milestones', 'count' => Milestone::count(), 'icon' => 'flag', 'route' => 'admin.milestones.index', 'tone' => 'red', 'sub' => null],
            ['label' => 'Partners', 'count' => Partner::count(), 'icon' => 'handshake', 'route' => 'admin.partners.index', 'tone' => 'amber', 'sub' => null],
            ['label' => 'Donations', 'count' => Donation::count(), 'icon' => 'hand-holding-dollar', 'route' => 'admin.donations.index', 'tone' => 'violet', 'sub' => '৳ ' . number_format($verifiedSum) . ' verified'],
            ['label' => 'Messages', 'count' => ContactMessage::count(), 'icon' => 'envelope', 'route' => 'admin.contacts.index', 'tone' => 'teal', 'sub' => $newMessages . ' new'],
            ['label' => 'Join requests', 'count' => JoinRequest::count(), 'icon' => 'user-check', 'route' => 'admin.join-requests.index', 'tone' => 'indigo', 'sub' => $newJoins . ' new'],
            ['label' => 'Subscribers', 'count' => NewsletterSubscriber::where('status', 'subscribed')->count(), 'icon' => 'paper-plane', 'route' => 'admin.subscribers.index', 'tone' => 'blue', 'sub' => null],
        ];

        // ---- SEO health: meta title + meta description ----
        $seo = collect([
            'Projects'   => Project::class,
            'Blog posts' => Blog::class,
            'Pages'      => Page::class,
        ])->map(function (string $model, string $label) {
            $total   = $model::count();
            $missing = $model::where(fn ($q) => $q
                ->whereNull('meta_title')->orWhere('meta_title', '')
                ->orWhereNull('meta_description')->orWhere('meta_description', ''))->count();

            return [
                'label'   => $label,
                'total'   => $total,
                'missing' => $missing,
                'percent' => $total ? (int) round(($total - $missing) / $total * 100) : null,
            ];
        })->values();

        // Text that still starts with "[": the website hides it, so the section looks empty.
        $placeholders = Project::where(fn ($q) => $q->where('date', 'like', '[%')->orWhere('location', 'like', '[%')->orWhere('beneficiaries', 'like', '[%')->orWhere('goal', 'like', '[%'))->count();

        $attention = [];
        if ($pending) {
            $attention[] = ['tone' => 'red', 'text' => $pending . ' ' . Str::plural('donation', $pending) . ' waiting to be verified', 'route' => route('admin.donations.index', ['status' => 'pending'])];
        }
        if ($newMessages + $newJoins) {
            $attention[] = ['tone' => 'blue', 'text' => ($newMessages + $newJoins) . ' new ' . Str::plural('message', $newMessages + $newJoins) . ' and join requests', 'route' => route('admin.contacts.index', ['status' => 'new'])];
        }
        if ($placeholders) {
            $attention[] = ['tone' => 'amber', 'text' => $placeholders . ' ' . Str::plural('project', $placeholders) . ' still have [placeholder] facts', 'route' => route('admin.projects.index')];
        }
        if ($missing = $seo->sum('missing')) {
            $attention[] = ['tone' => 'amber', 'text' => $missing . ' ' . Str::plural('page', $missing) . ' missing an SEO title or description', 'route' => null];
        }

        // Public API: always the real routes under /v1, so this list never goes out of date
        $apis = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'v1/') || $r->uri() === 'v1')
            ->map(fn ($r) => ['method' => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->first(), 'path' => '/' . preg_replace('/\{(\w+)[^}]*\}/', '{$1}', $r->uri()), 'live' => true])
            ->sortBy([['path', 'asc'], ['method', 'asc']])
            ->values();

        return view('admin.dashboard', [
            'greeting'  => $greeting,
            'firstName' => explode(' ', auth()->user()->name)[0],
            'tiles'     => $tiles,
            'donations' => Donation::latest('id')->take(5)->get(),
            'seo'       => $seo,
            'attention' => $attention,
            'posts'     => Blog::with('category')->latest()->take(4)->get(),
            'apis'      => $apis,
            'apiBase'   => url('/v1'),
        ]);
    }
}
