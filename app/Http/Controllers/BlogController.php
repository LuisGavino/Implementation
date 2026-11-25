<?php

namespace App\Http\Controllers;

use App\Blog;
use App\Http\Requests\Blog\CreateBlogRequest;
use App\Http\Requests\Blog\UpdateBlogRequest;
use App\Services\BlogService;
use App\Services\CategoryService;

class BlogController extends Controller
{
    public function __construct(
        protected BlogService $blogService,
        protected CategoryService $categoryService
    ) {
        $this->middleware('verifyCategoriesCount')->only(['create', 'store']);
    }

    public function index()
    {
        return view('blog.index')->with('blog', $this->blogService->getAll());
    }

    public function create()
    {
        return view('blog.create')->with('categories', $this->categoryService->getAll());
    }

    public function store(CreateBlogRequest $request)
    {
        $this->blogService->create([
            'title' => $request->title,
            'description' => $request->description,
            'content' => $request->content,
            'published_at' => $request->published_at,
            'category_id' => $request->category,
        ], $request->file('image'));

        // flash message
        session()->flash('success', 'Blog Created Successfully');

        // redirect
        return redirect(route('blog.index'));
    }

    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit(Blog $blog)
    {
        return view('blog.create')
            ->with('blogs', $blog)
            ->with('categories', $this->categoryService->getAll());
    }

    /**
     * Update the specified resource in storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateBlogRequest $request, Blog $blog)
    {
        $data = $request->only(['title', 'description', 'published_at', 'content']);

        $this->blogService->update(
            $blog,
            $data,
            $request->hasFile('image') ? $request->file('image') : null
        );

        // redirect user
        session()->flash('success', 'Blog updated successfully');

        return redirect(route('blog.index'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id) {}

    /**
     * Display a list of unavailable destinations.
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed() {}

    public function restore($id) {}
}
