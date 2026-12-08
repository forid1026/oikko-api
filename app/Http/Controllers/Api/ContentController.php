<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Fund;
use App\Models\GalleryItem;
use App\Models\ImpactTier;
use App\Models\JoinType;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PaymentMethod;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\TeamMember;
use App\Support\ApiPresenter as P;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Read-only website content. Every response is { "data": ... }. */
class ContentController extends Controller
{
    /** GET /v1/site: name, contact details, links, numbers, home video */
    public function site(): JsonResponse
    {
        return $this->data(P::site());
    }

    /** GET /v1/home: everything the home page needs in one call */
    public function home(): JsonResponse
    {
        return $this->data([
            'site'       => P::site(),
            'slides'     => $this->slides(),
            'projects'   => Project::published()->with('category')->where('status', 'ongoing')->where('is_featured', true)->ordered()->get()->map(fn ($p) => P::projectItem($p)),
            'funds'      => Fund::active()->with('category')->ordered()->get()->map(fn ($f) => P::fund($f)),
            'milestones' => Milestone::active()->ordered()->get()->map(fn ($m) => P::milestone($m)),
            'partners'   => Partner::active()->ordered()->get()->map(fn ($p) => P::partner($p)),
            'joinTypes'  => JoinType::active()->ordered()->get()->map(fn ($j) => P::joinType($j)),
            'founder'    => P::founder(),
            'posts'      => Blog::published()->with('category')->orderByDesc('published_at')->take(3)->get()->map(fn ($b) => P::post($b)),
            'quickAmounts' => $this->quickAmounts(),
        ]);
    }

    /**
     * GET /v1/bootstrap: the shared data every page of the site uses (header, footer, slider,
     * funds, donation info ...) in one call. The Nuxt site loads this once at start.
     * Gallery and team can grow large, so their pages fetch /v1/gallery and /v1/team themselves.
     */
    public function bootstrap(): JsonResponse
    {
        $donation = $this->donation()->getData(true)['data'];
        unset($donation['funds']);

        return $this->data([
            'site'       => P::site(),
            'categories' => ProjectCategory::ordered()->get()->map->toApi(),
            'slides'     => $this->slides(),
            'funds'      => Fund::active()->with('category')->ordered()->get()->map(fn ($f) => P::fund($f)),
            'milestones' => Milestone::active()->ordered()->get()->map(fn ($m) => P::milestone($m)),
            'partners'   => Partner::active()->ordered()->get()->map(fn ($p) => P::partner($p)),
            'joinTypes'  => JoinType::active()->ordered()->get()->map(fn ($j) => P::joinType($j)),
            'founder'    => P::founder(),
            'donation'   => $donation,
        ]);
    }

    /** GET /v1/categories */
    public function categories(): JsonResponse
    {
        return $this->data(ProjectCategory::ordered()->get()->map->toApi());
    }

    /** GET /v1/sliders */
    public function sliders(): JsonResponse
    {
        return $this->data($this->slides());
    }

    /** GET /v1/funds */
    public function funds(): JsonResponse
    {
        return $this->data(Fund::active()->with('category')->ordered()->get()->map(fn ($f) => P::fund($f)));
    }

    /** GET /v1/funds/{slug} */
    public function fund(string $slug): JsonResponse
    {
        return $this->data(P::fund(Fund::active()->with('category')->where('slug', $slug)->firstOrFail()));
    }

    /**
     * GET /v1/gallery
     * Optional: ?category=food  ?limit=6 (first N)  ?per_page=24&page=2 (pages, max 100, with "meta")
     * No paging option = all photos.
     */
    public function gallery(Request $request): JsonResponse
    {
        $query = GalleryItem::active()->with('category')
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('key', $request->query('category'))))
            ->ordered();

        $perPage = (int) $request->query('per_page', 0);
        if ($perPage > 0) {
            $page = $query->paginate(min($perPage, 100));

            return response()->json([
                'data' => collect($page->items())->map(fn ($g) => P::galleryItem($g)),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            ]);
        }

        $limit = (int) $request->query('limit', 0);
        $items = $query->when($limit > 0, fn ($q) => $q->take(min($limit, 100)))->get();

        return $this->data($items->map(fn ($g) => P::galleryItem($g)));
    }

    /** GET /v1/team: all members, plus the same list split by group (founders, executives, members) */
    public function team(): JsonResponse
    {
        $all = TeamMember::active()->ordered()->get()->map(fn ($m) => P::member($m));

        return $this->data([
            'all'        => $all->values(),
            'founders'   => $all->where('group', 'founder')->values(),
            'executives' => $all->where('group', 'executive')->values(),
            'members'    => $all->where('group', 'member')->values(),
        ]);
    }

    /** GET /v1/milestones */
    public function milestones(): JsonResponse
    {
        return $this->data(Milestone::active()->ordered()->get()->map(fn ($m) => P::milestone($m)));
    }

    /** GET /v1/partners */
    public function partners(): JsonResponse
    {
        return $this->data(Partner::active()->ordered()->get()->map(fn ($p) => P::partner($p)));
    }

    /** GET /v1/join-types */
    public function joinTypes(): JsonResponse
    {
        return $this->data(JoinType::active()->ordered()->get()->map(fn ($j) => P::joinType($j)));
    }

    /** GET /v1/founder */
    public function founder(): JsonResponse
    {
        return $this->data(P::founder());
    }

    /** GET /v1/donation: everything on /donate (numbers, bank, texts, funds) */
    public function donation(): JsonResponse
    {
        $d = Setting::group('donation');

        return $this->data([
            'mobileBanking'     => PaymentMethod::active()->ordered()->get()->map(fn ($m) => P::paymentMethod($m)),
            'bankTransfer'      => collect($d['bank'] ?? [])->map(fn ($r) => array_filter([
                'label'     => $r['label'] ?? '',
                'value'     => $r['value'] ?? '',
                'copyValue' => ($r['copy_value'] ?? '') ?: null,
            ], fn ($v) => $v !== null))->values(),
            'impactTiers'       => ImpactTier::active()->ordered()->get()->map(fn ($t) => ['amount' => $t->amount, 'title' => $t->title, 'description' => (string) $t->description]),
            'confirmationSteps' => array_values($d['confirmation_steps'] ?? []),
            'warningText'       => (string) $d['warning_text'],
            'transparencyText'  => (string) $d['transparency_text'],
            'quickAmounts'      => $this->quickAmounts(),
            'funds'             => Fund::active()->with('category')->ordered()->get()->map(fn ($f) => P::fund($f)),
        ]);
    }

    /** GET /v1/pages */
    public function pages(): JsonResponse
    {
        return $this->data(Page::where('is_active', true)->orderBy('title')->get()->map(fn ($p) => P::page($p)));
    }

    /** GET /v1/pages/{slug} (privacy, terms ...) */
    public function page(string $slug): JsonResponse
    {
        return $this->data(P::page(Page::where('is_active', true)->where('slug', $slug)->firstOrFail(), true));
    }

    private function slides()
    {
        return Slider::active()->with('category')->ordered()->get()->map(fn ($s) => P::slide($s));
    }

    private function quickAmounts(): array
    {
        return array_values(array_map('intval', array_filter((array) Setting::group('donation')['quick_amounts'])));
    }

    private function data(mixed $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }
}
