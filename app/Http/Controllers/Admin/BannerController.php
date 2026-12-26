<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    use ManagesUploads;

    public function index(): View
    {
        return view('admin.banners.index', [
            'banners' => Banner::ordered()->get(),
            'liveId' => Banner::active()->ordered()->value('id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true])]);
    }

    public function store(BannerRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $data['image'] = $this->storeUpload($request->file('image'), 'banners');
        $data['sort_order'] ??= (int) Banner::max('sort_order') + 1;

        $banner = Banner::create($data);
        $audit->record('banner.created', "Banner \"{$banner->title}\" criado", $banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner criado.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner]);
    }

    public function update(BannerRequest $request, Banner $banner, AuditLogger $audit): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $data['sort_order'] ??= $banner->sort_order;
        $banner->fill($data);

        if ($request->hasFile('image')) {
            $this->deleteUpload($banner->image);
            $banner->image = $this->storeUpload($request->file('image'), 'banners');
            // A nova imagem substitui também as versões alternativas.
            $banner->image_small = null;
            $banner->image_fallback = null;
        }

        $changes = AuditLogger::diff($banner);
        $banner->save();

        if ($changes) {
            $audit->record('banner.updated', "Banner \"{$banner->title}\" alterado", $banner, ['campos' => array_keys($changes)]);
        }

        return redirect()->route('admin.banners.index')->with('success', 'Banner atualizado.');
    }

    public function destroy(Banner $banner, AuditLogger $audit): RedirectResponse
    {
        $title = $banner->title;
        $this->deleteUpload($banner->image);
        $banner->delete();
        $audit->record('banner.deleted', "Banner \"{$title}\" excluído", properties: ['banner' => $title]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner excluído. Sem banners ativos, a loja usa a arte padrão.');
    }
}
