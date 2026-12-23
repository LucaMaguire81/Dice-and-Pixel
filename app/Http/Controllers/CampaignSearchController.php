<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CampaignSearchController extends Controller
{
    public const MAX_QUERY_LENGTH = 120;

    public const MAX_CREATOR_LENGTH = 100;

    private const MODES = ['fulltext', 'exact', 'advanced'];

    private const PUBLIC_STATUSES = ['active', 'successful', 'unsuccessful'];

    private const SORTS = ['active', 'recent', 'popular', 'deadline'];

    /**
     * US18 / US19 / R204 / R202: Show the unified campaign discovery page with
     * keyword search, filters and sorting.
     */
    public function index(Request $request): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, self::MAX_QUERY_LENGTH);
        $rawMode = (string) $request->query('mode', 'fulltext');
        $mode = in_array($rawMode, self::MODES, true) ? $rawMode : 'fulltext';
        $creator = mb_substr(trim((string) $request->query('creator', '')), 0, self::MAX_CREATOR_LENGTH);

        $rawMinGoal = $request->query('min_goal');
        $minGoal = is_numeric($rawMinGoal) && (float) $rawMinGoal >= 0 && (float) $rawMinGoal <= Campaign::MAX_GOAL
            ? (float) $rawMinGoal
            : null;

        $rawMaxGoal = $request->query('max_goal');
        $maxGoal = is_numeric($rawMaxGoal) && (float) $rawMaxGoal >= 0 && (float) $rawMaxGoal <= Campaign::MAX_GOAL
            ? (float) $rawMaxGoal
            : null;

        $rawCategory = (string) $request->query('category', '');
        $categoryId = ctype_digit($rawCategory) && (int) $rawCategory > 0 ? (int) $rawCategory : null;

        $rawStatus = (string) $request->query('status', '');
        $status = in_array($rawStatus, self::PUBLIC_STATUSES, true) ? $rawStatus : null;

        $rawDeadline = trim((string) $request->query('deadline', ''));
        $deadline = ($rawDeadline !== '' && Campaign::isValidDeadlineFilter($rawDeadline)) ? $rawDeadline : null;

        $rawSort = (string) $request->query('sort', 'recent');
        $sort = in_array($rawSort, self::SORTS, true) ? $rawSort : 'recent';

        $campaigns = $this->buildSearchQuery($q, $mode, $creator, $minGoal, $maxGoal, $categoryId, $status, $deadline, $sort)
            ->paginate(12)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('pages.campaigns', [
            'campaigns' => $campaigns,
            'categories' => $categories,
            'q' => $q,
            'mode' => $mode,
            'creator' => $creator,
            'minGoal' => $minGoal !== null ? (string) $rawMinGoal : '',
            'maxGoal' => $maxGoal !== null ? (string) $rawMaxGoal : '',
            'selectedCategory' => $categoryId,
            'selectedStatus' => $status,
            'selectedDeadline' => $deadline,
            'selectedSort' => $sort,
            // US18: drives the empty-state copy without a @php block in the view.
            'hasFilters' => $q !== ''
                || $mode !== 'fulltext'
                || $creator !== ''
                || $minGoal !== null
                || $maxGoal !== null
                || $categoryId !== null
                || $status !== null
                || $deadline !== null
                || $sort !== 'recent',
        ]);
    }

    /**
     * US18 / US19 / R205: Search, filter, and sort campaigns and return results as JSON.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:'.self::MAX_QUERY_LENGTH],
            'mode' => ['nullable', 'string', 'in:fulltext,exact,advanced'],
            'creator' => ['nullable', 'string', 'max:'.self::MAX_CREATOR_LENGTH],
            'min_goal' => ['nullable', 'numeric', 'min:0', 'max:'.Campaign::MAX_GOAL],
            'max_goal' => ['nullable', 'numeric', 'min:0', 'max:'.Campaign::MAX_GOAL],
            'category' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'in:active,successful,unsuccessful,archived,suspended'],
            'deadline' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! Campaign::isValidDeadlineFilter((string) $value)) {
                        $fail('The selected deadline filter is invalid.');
                    }
                },
            ],
            'sort' => ['nullable', 'string', 'in:active,recent,popular,deadline'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid query parameters.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $validated = $validator->validated();
        $q = trim((string) ($validated['q'] ?? ''));
        $mode = (string) ($validated['mode'] ?? 'fulltext');
        $creator = trim((string) ($validated['creator'] ?? ''));
        $minGoal = isset($validated['min_goal']) ? (float) $validated['min_goal'] : null;
        $maxGoal = isset($validated['max_goal']) ? (float) $validated['max_goal'] : null;
        $categoryId = isset($validated['category']) ? (int) $validated['category'] : null;
        $status = $validated['status'] ?? null;
        $deadline = isset($validated['deadline']) ? trim((string) $validated['deadline']) : null;
        $sort = (string) ($validated['sort'] ?? 'recent');
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 12);

        $paginator = $this->buildSearchQuery($q, $mode, $creator, $minGoal, $maxGoal, $categoryId, $status, $deadline, $sort)
            ->paginate($perPage, ['*'], 'page', $page);

        $items = $paginator->getCollection()
            ->map(fn (Campaign $campaign): array => $campaign->toSummaryArray())
            ->values();

        return response()->json($items, 200, [
            'X-Total-Count' => (string) $paginator->total(),
            'X-Current-Page' => (string) $paginator->currentPage(),
            'X-Last-Page' => (string) $paginator->lastPage(),
        ]);
    }

    /**
     * Build the shared search, filter, and sort query used by HTML and JSON endpoints.
     */
    private function buildSearchQuery(
        string $q,
        string $mode,
        string $creator,
        ?float $minGoal,
        ?float $maxGoal,
        ?int $categoryId,
        ?string $status,
        ?string $deadline,
        string $sort
    ): Builder {
        $hasSearchRank = $q !== '' && in_array($mode, ['fulltext', 'advanced'], true);

        $query = Campaign::query()
            ->select('campaign.*')
            ->community()
            ->publiclyVisible()
            ->withRaised()
            ->withBackersCount()
            ->withCount('updates')
            ->with(['category', 'creator'])
            ->search($q, $mode, $creator)
            ->filter($categoryId, $status, $deadline);

        if ($minGoal !== null) {
            $query->where('campaign.goal', '>=', $minGoal);
        }

        if ($maxGoal !== null) {
            $query->where('campaign.goal', '<=', $maxGoal);
        }

        if ($sort === 'active') {
            $query->withRecentActivityCounts(30);
        }

        return $query->sortByCriterion($sort, $hasSearchRank);
    }
}
