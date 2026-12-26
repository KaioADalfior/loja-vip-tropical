<?php

namespace App\Livewire;

use App\Data\CatalogQuery;
use App\Services\Catalog\CatalogSearch;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Catálogo de /produtos: busca, categoria, ordenação e paginação sem recarregar a página.
 * Os filtros ficam na URL (?categoria=, ?busca=, ?ordem=, ?pagina=), então links e o botão
 * "voltar" do navegador continuam funcionando. Todo valor recebido é revalidado em CatalogQuery.
 */
class ProductCatalog extends Component
{
    #[Url(as: 'categoria', except: '')]
    public $categoria = '';

    #[Url(as: 'busca', except: '')]
    public $busca = '';

    #[Url(as: 'ordem', except: 'relevancia')]
    public $ordem = 'relevancia';

    #[Url(as: 'pagina', except: 1)]
    public $pagina = 1;

    public function mount(): void
    {
        $query = CatalogQuery::fromValues($this->categoria, $this->busca, $this->ordem);
        $this->categoria = $query->category ?? '';
        $this->busca = $query->term ?? '';
        $this->ordem = $query->sort;
        $this->pagina = max(1, is_numeric($this->pagina) ? (int) $this->pagina : 1);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['categoria', 'busca', 'ordem'], true)) {
            $this->pagina = 1;
        }
    }

    public function setCategory(string $slug = ''): void
    {
        $this->categoria = $slug;
        $this->pagina = 1;
    }

    public function clearSearch(): void
    {
        $this->busca = '';
        $this->pagina = 1;
    }

    public function clearFilters(): void
    {
        $this->reset('categoria', 'busca');
        $this->pagina = 1;
    }

    public function gotoPage(mixed $page, ?string $pageName = null): void
    {
        $this->pagina = max(1, (int) $page);
    }

    public function previousPage(?string $pageName = null): void
    {
        $this->gotoPage(((int) $this->pagina) - 1);
    }

    public function nextPage(?string $pageName = null): void
    {
        $this->gotoPage(((int) $this->pagina) + 1);
    }

    public function render(CatalogSearch $search): View
    {
        $data = $search->run(
            CatalogQuery::fromValues($this->categoria, $this->busca, $this->ordem),
            max(1, (int) $this->pagina),
        );

        // Categoria que não existe mais: limpa o filtro da URL.
        if ($this->categoria !== '' && ! $data['activeCategory']) {
            $this->categoria = '';
        }

        return view('livewire.product-catalog', $data);
    }
}
