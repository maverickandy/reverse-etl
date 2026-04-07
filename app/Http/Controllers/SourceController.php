<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Services\Connectors\ConnectorFactory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SourceController extends Controller
{
    protected ConnectorFactory $connectorFactory;

    public function __construct(ConnectorFactory $connectorFactory)
    {
        $this->connectorFactory = $connectorFactory;
    }

    /**
     * Display a listing of sources.
     */
    public function index()
    {
        $sources = Source::with('dataModels')
            ->latest()
            ->paginate(15);

        return view('sources.index', compact('sources'));
    }

    /**
     * Show the form for creating a new source.
     */
    public function create()
    {
        $availableTypes = $this->connectorFactory->getAvailableSourceTypes();

        return view('sources.create', compact('availableTypes'));
    }

    /**
     * Store a newly created source in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', $this->connectorFactory->getAvailableSourceTypes()),
            'credentials' => 'required|array',
            'config' => 'nullable|array',
        ]);

        try {
            $source = Source::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'credentials' => $validated['credentials'],
                'config' => $validated['config'] ?? [],
                'status' => 'active',
            ]);

            return redirect()
                ->route('sources.index')
                ->with('success', 'Source created successfully!');
        } catch (Exception $e) {
            Log::error('Failed to create source', [
                'error' => $e->getMessage(),
                'source_name' => $validated['name'] ?? null,
                'source_type' => $validated['type'] ?? null,
                // Never log credentials or config
            ]);

            return back()
                ->withInput($request->except(['credentials', 'config']))
                ->with('error', 'Failed to create source. Please check your configuration and try again.');
        }
    }

    /**
     * Display the specified source.
     */
    public function show(Source $source)
    {
        $source->load('dataModels.syncs');

        return view('sources.show', compact('source'));
    }

    /**
     * Show the form for editing the specified source.
     */
    public function edit(Source $source)
    {
        $availableTypes = $this->connectorFactory->getAvailableSourceTypes();

        return view('sources.edit', compact('source', 'availableTypes'));
    }

    /**
     * Update the specified source in storage.
     */
    public function update(Request $request, Source $source)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', $this->connectorFactory->getAvailableSourceTypes()),
            'credentials' => 'required|array',
            'config' => 'nullable|array',
            'status' => 'required|string|in:active,inactive',
        ]);

        try {
            $source->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'credentials' => $validated['credentials'],
                'config' => $validated['config'] ?? [],
                'status' => $validated['status'],
            ]);

            return redirect()
                ->route('sources.index')
                ->with('success', 'Source updated successfully!');
        } catch (Exception $e) {
            Log::error('Failed to update source', [
                'source_id' => $source->id,
                'source_name' => $source->name,
                'error' => $e->getMessage(),
                // Never log credentials or config
            ]);

            return back()
                ->withInput($request->except(['credentials', 'config']))
                ->with('error', 'Failed to update source. Please check your configuration and try again.');
        }
    }

    /**
     * Remove the specified source from storage.
     */
    public function destroy(Source $source)
    {
        try {
            // Check if source has dependent models
            $modelCount = $source->dataModels()->count();

            if ($modelCount > 0) {
                return back()->with('error', "Cannot delete source. It has {$modelCount} model(s) using it.");
            }

            $source->delete();

            return redirect()
                ->route('sources.index')
                ->with('success', 'Source deleted successfully!');
        } catch (Exception $e) {
            Log::error('Failed to delete source', [
                'source_id' => $source->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to delete source: ' . $e->getMessage());
        }
    }

    /**
     * Test the connection to a source.
     */
    public function test(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'credentials' => 'required|array',
        ]);

        try {
            $connector = $this->connectorFactory->makeSource($validated['type']);
            $connector->testConnection($validated['credentials']);

            return response()->json([
                'success' => true,
                'message' => 'Connection successful!',
            ]);
        } catch (Exception $e) {
            // Log detailed error for debugging
            Log::warning('Source connection test failed', [
                'type' => $validated['type'] ?? null,
                'error' => $e->getMessage(),
                // Never log credentials
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Connection failed. Please check your credentials and try again.',
            ], 422);
        }
    }
}
