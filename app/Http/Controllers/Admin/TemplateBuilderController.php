<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TemplateBuilder\StoreTemplateBuilderRequest;
use App\Http\Requests\TemplateBuilder\UpdateTemplateBuilderRequest;
use App\Models\TemplateBuilder;
use App\Services\TemplateBuilderService;
use Illuminate\Http\Request;

class TemplateBuilderController extends Controller
{
    public function index(Request $request)
    {
        $templates = TemplateBuilder::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('template_name', 'like', "%{$search}%")
                        ->orWhere('heading', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->type($request->input('template_type'))
            ->channel($request->input('channel'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.template-builder.index', $this->metadata() + [
            'templates' => $templates,
        ]);
    }

    public function create()
    {
        return view('admin.template-builder.create', $this->metadata() + [
            'template' => new TemplateBuilder(['status' => 'draft', 'channel' => 'email']),
        ]);
    }

    public function store(StoreTemplateBuilderRequest $request, TemplateBuilderService $service)
    {
        $template = $service->createTemplate($request->templateData());

        return redirect()->route('admin.template-builder.show', $template)->with('success', 'Template created.');
    }

    public function show(TemplateBuilder $templateBuilder)
    {
        return view('admin.template-builder.show', $this->metadata() + [
            'template' => $templateBuilder->load('logs.creator'),
        ]);
    }

    public function edit(TemplateBuilder $templateBuilder)
    {
        return view('admin.template-builder.edit', $this->metadata() + [
            'template' => $templateBuilder,
        ]);
    }

    public function update(UpdateTemplateBuilderRequest $request, TemplateBuilder $templateBuilder, TemplateBuilderService $service)
    {
        $service->updateTemplate($templateBuilder, $request->templateData());

        return redirect()->route('admin.template-builder.show', $templateBuilder)->with('success', 'Template updated.');
    }

    public function destroy(TemplateBuilder $templateBuilder, TemplateBuilderService $service)
    {
        $service->deleteTemplate($templateBuilder);

        return redirect()->route('admin.template-builder.index')->with('success', 'Template deleted.');
    }

    public function toggleStatus(TemplateBuilder $templateBuilder)
    {
        $templateBuilder->update([
            'status' => $templateBuilder->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('success', 'Template status updated.');
    }

    public function preview(TemplateBuilder $templateBuilder, TemplateBuilderService $service)
    {
        return view('admin.template-builder.preview', [
            'template' => $templateBuilder,
            'previewHtml' => $service->generatePreviewHtml($templateBuilder),
            'sampleData' => $service->sampleVariables(),
        ]);
    }

    public function duplicate(TemplateBuilder $templateBuilder, TemplateBuilderService $service)
    {
        $copy = $service->duplicateTemplate($templateBuilder);

        return redirect()->route('admin.template-builder.edit', $copy)->with('success', 'Template duplicated as draft.');
    }

    public function renderTemplate(Request $request, TemplateBuilderService $service)
    {
        $data = $request->validate([
            'content' => ['required', 'string'],
            'variables' => ['nullable', 'array'],
        ]);

        return response()->json([
            'success' => true,
            'html' => $service->replaceVariables($data['content'], $data['variables'] ?? $service->sampleVariables()),
        ]);
    }

    private function metadata(): array
    {
        return [
            'types' => TemplateBuilder::TYPES,
            'categories' => TemplateBuilder::CATEGORIES,
            'channels' => TemplateBuilder::CHANNELS,
            'statuses' => TemplateBuilder::STATUSES,
            'exampleVariables' => ['name', 'company', 'price', 'phone', 'restaurant_name', 'offer_details', 'course_name', 'location', 'cta_link'],
        ];
    }
}
