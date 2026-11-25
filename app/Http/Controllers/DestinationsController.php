<?php

namespace App\Http\Controllers;

use App\Destinations;
use App\Http\Requests\Destinations\CreateDestinationsRequest;
use App\Http\Requests\Destinations\UpdateDestinationsRequest;
use App\Services\CategoryService;
use App\Services\DestinationService;
use App\Services\TagService;

class DestinationsController extends Controller
{
    public function __construct(
        protected DestinationService $destinationService,
        protected CategoryService $categoryService,
        protected TagService $tagService
    ) {
        $this->middleware('verifyCategoriesCount')->only(['create', 'store']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('destinations.index')->with('destinations', $this->destinationService->getAll());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('create', Destinations::class);

        return view('destinations.create')
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function store(CreateDestinationsRequest $request)
    {
        $this->authorize('create', Destinations::class);

        $this->destinationService->create([
            'title' => $request->title,
            'description' => $request->description,
            'content' => $request->content,
            'pricing' => $request->pricing,
            'published_at' => $request->published_at,
            'category_id' => $request->category,
            'duration' => $request->duration,
            'group_size' => $request->group_size,
            'tour_type' => $request->tour_type,
        ], $request->file('image'), $request->tags);

        // flash message
        session()->flash('success', 'Destination Created Successfully');

        // redirect
        return redirect(route('destinations.index'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit(Destinations $destination)
    {
        $this->authorize('update', $destination);

        return view('destinations.create')
            ->with('destinations', $destination)
            ->with('categories', $this->categoryService->getAll())
            ->with('tags', $this->tagService->getAll());
    }

    /**
     * Update the specified resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateDestinationsRequest $request, Destinations $destination)
    {
        $this->authorize('update', $destination);

        $data = $request->only(['title', 'description', 'published_at', 'content', 'pricing', 'duration', 'group_size', 'tour_type']);

        $this->destinationService->update(
            $destination,
            $data,
            $request->hasFile('image') ? $request->file('image') : null,
            $request->tags
        );

        session()->flash('success', 'Destination updated successfully');

        return redirect(route('destinations.index'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $destination = $this->destinationService->findWithTrashedOrFail($id);

        $this->authorize('delete', $destination);

        $this->destinationService->delete($destination);

        session()->flash('success', 'Destination deleted successfully');

        return redirect(route('destinations.index'));
    }

    /**
     * Display a list of unavailable destinations.
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        return view('destinations.index')->with('destinations', $this->destinationService->getTrashed());
    }

    public function restore($id)
    {
        $destination = $this->destinationService->findWithTrashedOrFail($id);

        $this->authorize('restore', $destination);

        $this->destinationService->restore($destination);

        session()->flash('success', 'Destination restored successfully.');

        return redirect()->back();
    }
}
