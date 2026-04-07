<?php

namespace App\Http\Controllers;

use App\Models\DataModel;
use App\Models\Source;
use App\Services\Connectors\ConnectorFactory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DataModelController extends Controller
{
    protected ConnectorFactory $connectorFactory;

    public function __construct(ConnectorFactory $connectorFactory)
    {
        $this->connectorFactory = $connectorFactory;
    }

    /**
     * Display a listing of data models.
     */
    public function index()
    {
        $models = DataModel::with(['source', 'syncs'])
            ->latest()
            ->paginate(15);

        return view('models.index', compact('models'));
    }

    /**
     * Show the form for creating a new data model.
     */
    public function create()
    {
        $sources = Source::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('models.create', compact('sources'));
    }

    /**
     * Store a newly created data model in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_id' => 'required|exists:sources,id',
            'query' => 'required|string',
            'query_type' => 'required|string|in:raw_sql,dbt',
            'primary_key' => 'nullable|string|max:255',
        ]);

        try {
            $model = DataModel::create($validated);

            return redirect()
                ->route('models.index')
                ->with('success', 'Data model created successfully!');
        } catch (Exception $e) {
            Log::error('Failed to create data model', [
                'error' => $e->getMessage(),
                'model_name' => $validated['name'] ?? null,
                'source_id' => $validated['source_id'] ?? null,
                // Query may contain sensitive data, log with caution
            ]);

            return back()
                ->withInput()
                ->with('error', 'Failed to create data model. Please check your configuration and try again.');
        }
    }

    /**
     * Display the specified data model.
     */
    public function show(DataModel $model)
    {
        $model->load(['source', 'syncs']);

        return view('models.show', compact('model'));
    }

    /**
     * Show the form for editing the specified data model.
     */
    public function edit(DataModel $model)
    {
        $sources = Source::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('models.edit', compact('model', 'sources'));
    }

    /**
     * Update the specified data model in storage.
     */
    public function update(Request $request, DataModel $model)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_id' => 'required|exists:sources,id',
            'query' => 'required|string',
            'query_type' => 'required|string|in:raw_sql,dbt',
            'primary_key' => 'nullable|string|max:255',
        ]);

        try {
            $model->update($validated);

            return redirect()
                ->route('models.index')
                ->with('success', 'Data model updated successfully!');
        } catch (Exception $e) {
            Log::error('Failed to update data model', [
                'model_id' => $model->id,
                'model_name' => $model->name,
                'error' => $e->getMessage(),
                // Query may contain sensitive data, log with caution
            ]);

            return back()
                ->withInput()
                ->with('error', 'Failed to update data model. Please check your configuration and try again.');
        }
    }

    /**
     * Remove the specified data model from storage.
     */
    public function destroy(DataModel $model)
    {
        try {
            // Check if model has dependent syncs
            $syncCount = $model->syncs()->count();

            if ($syncCount > 0) {
                return back()->with('error', "Cannot delete model. It has {$syncCount} sync(s) using it.");
            }

            $model->delete();

            return redirect()
                ->route('models.index')
                ->with('success', 'Data model deleted successfully!');
        } catch (Exception $e) {
            Log::error('Failed to delete data model', [
                'model_id' => $model->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to delete data model: ' . $e->getMessage());
        }
    }

    /**
     * Preview query results and detect columns.
     */
    public function preview(Request $request)
    {
        $validated = $request->validate([
            'source_id' => 'required|exists:sources,id',
            'query' => 'required|string',
        ]);

        try {
            $source = Source::findOrFail($validated['source_id']);
            $connector = $this->connectorFactory->makeSource($source->type);

            // Extract a small sample (limit to 10 rows)
            $query = $this->limitQuery($validated['query'], 10);
            $results = [];
            $columns = [];

            // Get first batch only
            foreach ($connector->extractData($source->credentials, $query, 10) as $batch) {
                $results = $batch;
                break;
            }

            // Detect columns from first row
            if (!empty($results)) {
                $firstRow = $results[0];
                $columns = array_keys($firstRow);
            }

            return response()->json([
                'success' => true,
                'columns' => $columns,
                'preview' => $results,
                'row_count' => count($results),
            ]);
        } catch (Exception $e) {
            Log::error('Failed to preview query', [
                'error' => $e->getMessage(),
                'source_id' => $validated['source_id'] ?? null,
                // Log query for debugging but be careful with sensitive data
                'query_length' => strlen($validated['query'] ?? ''),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to execute query. Please check your SQL syntax and try again.',
            ], 422);
        }
    }

    /**
     * Add LIMIT clause to query if not present.
     */
    protected function limitQuery(string $query, int $limit): string
    {
        $query = trim($query);

        // Check if query already has LIMIT
        if (preg_match('/\bLIMIT\s+\d+\b/i', $query)) {
            return $query;
        }

        // Add LIMIT clause
        return $query . " LIMIT {$limit}";
    }
}
