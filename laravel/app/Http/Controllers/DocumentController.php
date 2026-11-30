<?php
namespace App\Http\Controllers;
use App\Models\Document;
use App\Models\DocumentSection;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $sections = DocumentSection::query()
            ->with('brand')
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get();
        $documentGroups = collect();
        $emptyMessage = 'Разделы документов скоро появятся.';
        if ($q !== '') {
            $documents = Document::query()
                ->with(['products.brand', 'products.categories', 'section.brand'])
                ->whereHas('section', function (Builder $query) {
                    $query->where('is_active', true)
                        ->where(function (Builder $inner) {
                            $inner->whereNull('external_url')
                                ->orWhere('external_url', '');
                        });
                })
                ->where(function (Builder $query) use ($q) {
                    $this->applySearchFilter($query, $q);
                })
                ->orderBy('sort')
                ->orderBy('id')
                ->get();
            $documentGroups = $this->groupDocumentsAcrossSections($documents, $q);
            $emptyMessage = 'Таких документов не найдено, проверьте правильность поиска ...';
        }
        if ($this->wantsDocsPartial($request)) {
            return view('documents._results', [
                'mode' => 'index',
                'q' => $q,
                'sections' => $sections,
                'documentGroups' => $documentGroups,
                'emptyMessage' => $emptyMessage,
            ]);
        }
        return view('documents.index', [
            'sections' => $sections,
            'documentGroups' => $documentGroups,
            'searchQuery' => $q,
            'emptyMessage' => $emptyMessage,
        ]);
    }
    public function section(Request $request, string $section): View|RedirectResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            return redirect()->route('documents.index', ['q' => $q]);
        }
        $sectionModel = DocumentSection::query()
            ->with([
                'brand',
                'documents' => fn ($docs) => $docs->with(['products.brand', 'products.categories'])->orderBy('sort')->orderBy('id'),
            ])
            ->where('slug', $section)
            ->where('is_active', true)
            ->firstOrFail();
        if ($sectionModel->isExternal()) {
            return redirect()->away($sectionModel->external_url);
        }
        $documentGroups = $this->groupDocumentsByProduct($sectionModel->documents);
        return view('documents.section', [
            'section' => $sectionModel,
            'documentGroups' => $documentGroups,
            'searchQuery' => '',
            'emptyMessage' => 'Документы раздела скоро будут загружены.',
        ]);
    }
    private function applySearchFilter(Builder $query, string $q): void
    {
        $like = '%'.$q.'%';
        $query->where(function (Builder $inner) use ($like) {
            $inner->whereHas('products', function (Builder $product) use ($like) {
                $product->where('name', 'like', $like)
                    ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $like));
            })->orWhereHas('section.brand', fn (Builder $brand) => $brand->where('name', 'like', $like));
        });
    }
    private function groupDocumentsByProduct(Collection $documents): Collection
    {
        $grouped = [];
        foreach ($documents as $document) {
            $products = $document->products;
            if ($products->isEmpty()) {
                $this->pushDocumentIntoGroup($grouped, 0, 'Общие документы', null, null, $document);
                continue;
            }
            foreach ($products as $product) {
                $this->pushDocumentIntoGroup(
                    $grouped,
                    (int) $product->id,
                    $product->name,
                    $product,
                    null,
                    $document,
                );
            }
        }
        return collect($grouped)
            ->map(function (array $group): array {
                $group['documents'] = $group['documents']->unique('id')->values();
                return $group;
            })
            ->sortBy(fn (array $group) => [
                $group['key'] === 0 ? 1 : 0,
                mb_strtolower($group['title']),
            ])
            ->values();
    }
    private function groupDocumentsAcrossSections(Collection $documents, string $q = ''): Collection
    {
        $grouped = [];
        foreach ($documents as $document) {
            $section = $document->section;
            $sectionId = (int) ($document->document_section_id ?: 0);
            $products = $document->products;
            if ($products->isEmpty()) {
                $groupKey = $sectionId.':0';
                $this->pushDocumentIntoGroup(
                    $grouped,
                    0,
                    'Общие документы',
                    null,
                    $section,
                    $document,
                    $groupKey,
                );
                continue;
            }
            $productsToShow = $products;
            if ($q !== '') {
                $matchingProducts = $products
                    ->filter(fn (Product $product): bool => $this->productMatchesQuery($product, $q))
                    ->values();
                if ($matchingProducts->isNotEmpty()) {
                    $productsToShow = $matchingProducts;
                }
            }
            foreach ($productsToShow as $product) {
                $groupKey = $sectionId.':'.$product->id;
                $this->pushDocumentIntoGroup(
                    $grouped,
                    (int) $product->id,
                    $product->name,
                    $product,
                    $section,
                    $document,
                    $groupKey,
                );
            }
        }
        return collect($grouped)
            ->map(function (array $group) use ($q): array {
                $group['documents'] = $group['documents']->unique('id')->values();
                $group['match_rank'] = $q === ''
                    ? 99
                    : $this->matchRank($group['title'], $q, $group['product'] ?? null);
                return $group;
            })
            ->sortBy(fn (array $group) => [
                $group['match_rank'],
                $group['key'] === 0 ? 1 : 0,
                mb_strtolower($group['title']),
                mb_strtolower($group['section']?->name ?? ''),
            ])
            ->values();
    }
    private function productMatchesQuery(Product $product, string $q): bool
    {
        $needle = mb_strtolower($q);
        if ($needle === '') {
            return true;
        }
        if (mb_strpos(mb_strtolower((string) $product->name), $needle) !== false) {
            return true;
        }
        $brandName = $product->brand?->name;
        if (is_string($brandName) && $brandName !== '' && mb_strpos(mb_strtolower($brandName), $needle) !== false) {
            return true;
        }
        return false;
    }
    private function matchRank(string $title, string $q, mixed $product = null): int
    {
        $needle = mb_strtolower(trim($q));
        if ($needle === '') {
            return 99;
        }
        $name = mb_strtolower($title);
        if ($name === $needle) {
            return 0;
        }
        if (str_starts_with($name, $needle)) {
            return 1;
        }
        if (mb_strpos($name, $needle) !== false) {
            return 2;
        }
        if ($product instanceof Product) {
            $brandName = $product->brand?->name;
            if (is_string($brandName) && $brandName !== '') {
                $brand = mb_strtolower($brandName);
                if ($brand === $needle) {
                    return 3;
                }
                if (str_starts_with($brand, $needle)) {
                    return 4;
                }
                if (mb_strpos($brand, $needle) !== false) {
                    return 5;
                }
            }
        }
        return 6;
    }
    private function pushDocumentIntoGroup(
        array &$grouped,
        int $key,
        string $title,
        mixed $product,
        mixed $section,
        Document $document,
        ?string $groupKey = null,
    ): void {
        $index = $groupKey ?? (string) $key;
        if (! isset($grouped[$index])) {
            $grouped[$index] = [
                'key' => $key,
                'title' => $title,
                'product' => $product,
                'section' => $section,
                'documents' => collect(),
            ];
        }
        $grouped[$index]['documents']->push($document);
    }
    private function wantsDocsPartial(Request $request): bool
    {
        return $request->ajax()
            || $request->headers->get('X-Requested-With') === 'XMLHttpRequest';
    }
}
