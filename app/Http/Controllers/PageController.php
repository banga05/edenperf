<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\Faq;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\Training;
use App\Support\Poles;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'poles' => Poles::published(),
            'projects' => Project::visible()->take(3)->get(),
            'testimonials' => Testimonial::visible()->take(6)->get(),
            'faqs' => Faq::visible()->whereNull('pole')->get(),
            'posts' => Post::published()->with('category')->latest('published_at')->take(3)->get(),
        ]);
    }

    public function pole(string $poleSlug): View
    {
        $pole = Poles::findBySlug($poleSlug);
        abort_unless($pole && $pole['is_published'], 404);
        $key = $pole['key'];

        return view('pages.pole', [
            'pole' => $pole,
            'faqs' => Faq::visible()->where('pole', $key)->get(),
            'testimonials' => Testimonial::visible()->where('pole', $key)->take(6)->get(),
            'projects' => Project::visible()->where('pole', $key)->take(2)->get(),
            'trainings' => Training::published()->where('pole', $key)->with('upcomingSessions')->get(),
            'downloads' => Download::visible()->where('pole', $key)->take(3)->get(),
            'otherPoles' => collect(Poles::published())->except($key)->all(),
        ]);
    }

    public function projects(): View
    {
        return view('pages.projects', [
            'projects' => Project::visible()->get(),
        ]);
    }

    public function project(Project $project): View
    {
        abort_unless($project->is_published && (! $project->pole || Poles::isPublished($project->pole)), 404);

        return view('pages.project', [
            'project' => $project,
            'others' => Project::visible()->whereKeyNot($project->getKey())->take(2)->get(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'faqs' => Faq::visible()->whereNull('pole')->get(),
        ]);
    }

    public function thanks(): View
    {
        return view('pages.thanks', ['name' => session('quote_name')]);
    }

    public function legal(): View
    {
        return view('pages.legal');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
        ];

        foreach (Poles::published() as $pole) {
            $urls[] = ['loc' => $pole['url'], 'priority' => '0.9'];
        }

        $urls[] = ['loc' => route('projects'), 'priority' => '0.7'];
        foreach (Project::visible()->get() as $project) {
            $urls[] = ['loc' => route('projects.show', $project), 'priority' => '0.6', 'lastmod' => $project->updated_at?->toAtomString()];
        }

        $urls[] = ['loc' => route('trainings.index'), 'priority' => '0.8'];
        foreach (Training::published()->get() as $training) {
            $urls[] = ['loc' => route('trainings.show', $training), 'priority' => '0.7', 'lastmod' => $training->updated_at?->toAtomString()];
        }

        $urls[] = ['loc' => route('blog.index'), 'priority' => '0.8'];
        foreach (PostCategory::query()->whereHas('posts', fn ($q) => $q->published())->get() as $category) {
            $urls[] = ['loc' => route('blog.category', $category), 'priority' => '0.5'];
        }
        foreach (Post::published()->latest('published_at')->get() as $post) {
            $urls[] = ['loc' => route('blog.show', $post), 'priority' => '0.7', 'lastmod' => $post->updated_at?->toAtomString()];
        }

        $downloads = Download::visible()->get();
        if ($downloads->isNotEmpty()) {
            $urls[] = ['loc' => route('downloads.index'), 'priority' => '0.7'];
            foreach ($downloads as $download) {
                $urls[] = ['loc' => route('downloads.show', $download), 'priority' => '0.7', 'lastmod' => $download->updated_at?->toAtomString()];
            }
        }

        $urls[] = ['loc' => route('contact'), 'priority' => '0.7'];
        $urls[] = ['loc' => route('legal'), 'priority' => '0.2'];
        $urls[] = ['loc' => route('privacy'), 'priority' => '0.2'];

        return response()->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /merci', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
