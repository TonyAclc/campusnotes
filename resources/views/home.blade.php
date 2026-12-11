@extends('layouts.app')

@section('title', 'CampusNotes — Better notes. Better study sessions.')

@section('content')
    {{-- Hero ------------------------------------------------------------ --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="container">
            <div class="hero__copy">
                <p class="pill">
                    <span class="pill__dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    Lecture notes &middot; Reviewers &middot; Study guides
                </p>

                <h1 class="hero__title" id="hero-title">
                    <span class="hero__title-line">Better notes.</span>
                    <span class="hero__title-accent">Better study sessions.</span>
                </h1>

                <p class="hero__lead">
                    Discover and share lecture notes, reviewers and study guides with your classmates,
                    organised by course so the right material is ready when you sit down to study.
                </p>

                <div class="hero__actions">
                    <x-button href="#explore" size="lg" icon-end="arrow-down">Explore Notes</x-button>
                    @auth
                        <x-button :href="route('notes.create')" variant="secondary" size="lg">Upload a Note</x-button>
                    @else
                        <x-button :href="route('login')" variant="secondary" size="lg">Log In</x-button>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    {{-- Recently shared notes ------------------------------------------- --}}
    <section class="resources" id="explore" aria-labelledby="explore-title">
        <div class="container">
            <div class="resources__head">
                <p class="eyebrow">Recently shared</p>
                <h2 class="resources__title" id="explore-title">A little help for your next class</h2>
                <p class="resources__lead">Discover notes shared by fellow students.</p>
            </div>

            @if ($featuredResources->isNotEmpty())
                <div class="resources__grid glow">
                    @foreach ($featuredResources as $resource)
                        <x-resource-preview
                            :subject="$resource->course->subject->name"
                            :title="$resource->course->name"
                            :format="$resource->file_type"
                            :tone="$resource->course->subject->tone()"
                        />
                    @endforeach
                </div>
            @else
                <div class="empty-state empty-state--compact">
                    <span class="icon-tile icon-tile--blue"><x-icon name="file-text" /></span>
                    <p class="empty-state__title">No notes have been shared yet</p>
                    <p class="empty-state__text">Be the first to share lecture notes, a reviewer or a study guide with your classmates.</p>
                </div>
            @endif

            {{-- Browsing needs an account, so guests are sent to log in first. --}}
            <div class="resources__actions">
                <x-button :href="auth()->check() ? route('notes.index') : route('login')" size="lg" icon-end="arrow-right">Explore notes</x-button>
            </div>
        </div>
    </section>

    {{-- How it works ----------------------------------------------------- --}}
    <section class="section" id="how-it-works" aria-labelledby="how-title">
        <div class="container">
            <div class="section-head section-head--center">
                <p class="eyebrow">How it works</p>
                <h2 class="section-head__title" id="how-title">From lecture to exam in three steps</h2>
                <p class="section-head__lead">
                    CampusNotes keeps the material your classmates already make in one place,
                    organised by the courses you take.
                </p>
            </div>

            <ol class="steps">
                <x-step number="01" title="Discover" icon="search" tone="blue">
                    Search by course code or subject to find lecture notes, reviewers and study guides
                    from classmates who took the same class.
                </x-step>

                <x-step number="02" title="Learn" icon="book-open" tone="violet">
                    Study from clear, organised material, and compare a classmate's explanation when a
                    topic from lecture didn't quite click.
                </x-step>

                <x-step number="03" title="Share" icon="share" tone="amber">
                    Pass on your own notes and reviewers after class, so the next study session is
                    easier for everyone in your course.
                </x-step>
            </ol>
        </div>
    </section>

    {{-- Closing CTA ------------------------------------------------------ --}}
    <section class="cta" aria-labelledby="cta-title">
        <div class="container">
            <div class="glow">
                <div class="frame">
                    <div class="frame__panel cta__panel">
                        <h2 class="cta__title" id="cta-title">Ready for your next study session?</h2>
                        @auth
                            <p class="cta__text">
                                Browse notes from your courses, or share something that helped you study.
                            </p>

                            <div class="cta__actions">
                                <x-button :href="route('notes.index')" size="lg" icon-end="arrow-right">Browse Notes</x-button>
                                <x-button :href="route('notes.create')" variant="secondary" size="lg">Upload a Note</x-button>
                            </div>
                        @else
                            <p class="cta__text">
                                Log in to explore notes from your courses and share what helped you study.
                            </p>

                            <div class="cta__actions">
                                <x-button :href="route('login')" size="lg" icon-end="arrow-right">Log In</x-button>
                                <x-button :href="route('register')" variant="secondary" size="lg">Create an Account</x-button>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
