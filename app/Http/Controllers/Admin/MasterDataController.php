<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MasterDataRequest;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * CRUD generik untuk data referensi: fasilitas, layanan pendukung,
 * kategori pembelajaran, dan kebutuhan dukungan belajar.
 */
abstract class MasterDataController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function routePrefix(): string;

    abstract protected function title(): string;

    abstract protected function usageRelation(): string;

    protected function description(): string
    {
        return '';
    }

    public function table(): string
    {
        $class = $this->model();

        return (new $class)->getTable();
    }

    public function index(Request $request): View
    {
        $class = $this->model();
        $items = $class::query()
            ->withCount($this->usageRelation())
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.master.index', $this->viewData() + ['items' => $items, 'editing' => null]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $class = $this->model();
        $item = $class::create($request->validated() + ['slug' => $this->slug($request->input('name'))]);
        ActivityLogger::log('master.created', "{$this->title()}: menambah {$item->name}", $item);

        return redirect()->route($this->routePrefix().'.index')->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit(Request $request, string $item): View
    {
        $class = $this->model();
        $items = $class::query()->withCount($this->usageRelation())->orderBy('name')->paginate(20);

        return view('admin.master.index', $this->viewData() + [
            'items' => $items,
            'editing' => $class::findOrFail($item),
        ]);
    }

    public function update(MasterDataRequest $request, string $item): RedirectResponse
    {
        $class = $this->model();
        $model = $class::findOrFail($item);
        $model->update($request->validated() + ['slug' => $this->slug($request->input('name'), $model->id)]);
        ActivityLogger::log('master.updated', "{$this->title()}: memperbarui {$model->name}", $model);

        return redirect()->route($this->routePrefix().'.index')->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(string $item): RedirectResponse
    {
        $class = $this->model();
        $model = $class::findOrFail($item);
        $name = $model->name;
        $model->delete();
        ActivityLogger::log('master.deleted', "{$this->title()}: menghapus {$name}");

        return redirect()->route($this->routePrefix().'.index')->with('success', 'Data berhasil dihapus.');
    }

    private function viewData(): array
    {
        return [
            'title' => $this->title(),
            'description' => $this->description(),
            'routePrefix' => $this->routePrefix(),
            'usageKey' => Str::snake($this->usageRelation()).'_count',
            'usageLabel' => $this->usageLabel(),
        ];
    }

    protected function usageLabel(): string
    {
        return 'Dipakai';
    }

    private function slug(string $name, ?int $ignore = null): string
    {
        $class = $this->model();
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($class::where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
