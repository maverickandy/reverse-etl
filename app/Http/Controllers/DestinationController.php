<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\Connectors\ConnectorFactory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DestinationController extends Controller
{
    protected ConnectorFactory $connectorFactory;

    public function __construct(ConnectorFactory $connectorFactory)
    {
        $this->connectorFactory = $connectorFactory;
    }

    /**
     * Display a listing of destinations.
     */
    public function index()
    {
        $destinations = Destination::with('syncs')
            ->latest()
            ->paginate(15);

        return view('destinations.index', compact('destinations'));
    }

    /**
     * Show the form for creating a new destination.
     */
    public function create()
    {
        $availableTypes = $this->connectorFactory->getAvailableDestinationTypes();

        return view('destinations.create', compact('availableTypes'));
    }

    /**
     * Store a newly created destination in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', $this->connectorFactory->getAvailableDestinationTypes()),
            'credentials' => 'nullable|array',
            'config' => 'required|array',
        ]);

        try {
            $destination = Destination::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'credentials' => $validated['credentials'] ?? [],
                'config' => $validated['config'],
                'status' => 'active',
            ]);

            return redirect()
                ->route('destinations.index')
                ->with('success', 'Destination created successfully!');
        } catch (Exception $e) {
            Log::error('Failed to create destination', [
                'error' => $e->getMessage(),
                'destination_name' => $validated['name'] ?? null,
                'destination_type' => $validated['type'] ?? null,
                // Never log credentials or config
            ]);

            return back()
                ->withInput($request->except(['credentials', 'config']))
                ->with('error', 'Failed to create destination. Please check your configuration and try again.');
        }
    }

    /**
     * Display the specified destination.
     */
    public function show(Destination $destination)
    {
        $destination->load('syncs.dataModel');

        return view('destinations.show', compact('destination'));
    }

    /**
     * Show the form for editing the specified destination.
     */
    public function edit(Destination $destination)
    {
        $availableTypes = $this->connectorFactory->getAvailableDestinationTypes();

        return view('destinations.edit', compact('destination', 'availableTypes'));
    }

    /**
     * Update the specified destination in storage.
     */
    public function update(Request $request, Destination $destination)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', $this->connectorFactory->getAvailableDestinationTypes()),
            'credentials' => 'nullable|array',
            'config' => 'required|array',
            'status' => 'required|string|in:active,inactive',
        ]);

        try {
            $destination->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'credentials' => $validated['credentials'] ?? [],
                'config' => $validated['config'],
                'status' => $validated['status'],
            ]);

            return redirect()
                ->route('destinations.index')
                ->with('success', 'Destination updated successfully!');
        } catch (Exception $e) {
            Log::error('Failed to update destination', [
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'error' => $e->getMessage(),
                // Never log credentials or config
            ]);

            return back()
                ->withInput($request->except(['credentials', 'config']))
                ->with('error', 'Failed to update destination. Please check your configuration and try again.');
        }
    }

    /**
     * Remove the specified destination from storage.
     */
    public function destroy(Destination $destination)
    {
        try {
            // Check if destination has dependent syncs
            $syncCount = $destination->syncs()->count();

            if ($syncCount > 0) {
                return back()->with('error', "Cannot delete destination. It has {$syncCount} sync(s) using it.");
            }

            $destination->delete();

            return redirect()
                ->route('destinations.index')
                ->with('success', 'Destination deleted successfully!');
        } catch (Exception $e) {
            Log::error('Failed to delete destination', [
                'destination_id' => $destination->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to delete destination: ' . $e->getMessage());
        }
    }

    /**
     * Test the connection to a destination.
     */
    public function test(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'credentials' => 'nullable|array',
            'config' => 'required|array',
        ]);

        try {
            $connector = $this->connectorFactory->makeDestination($validated['type']);
            $connector->testConnection(
                $validated['credentials'] ?? [],
                $validated['config']
            );

            return response()->json([
                'success' => true,
                'message' => 'Connection successful!',
            ]);
        } catch (Exception $e) {
            // Log detailed error for debugging
            Log::warning('Destination connection test failed', [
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
