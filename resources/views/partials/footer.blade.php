<footer class="footer">
    <div class="container">
        <div class="footer__inner">
            <div class="footer__brand-col">
                <x-brand />
                <p class="footer__tagline">Lecture notes, reviewers and study guides, shared between classmates.</p>
            </div>

            <nav aria-label="Footer">
                <ul class="footer__links">
                    @auth
                        <li><a href="{{ route('notes.index') }}">Browse Notes</a></li>
                        <li><a href="{{ route('notes.create') }}">Upload a Note</a></li>
                        <li><a href="{{ route('notes.mine') }}">My Uploads</a></li>
                        <li><a href="{{ route('bookmarks.index') }}">Saved Notes</a></li>
                        <li><a href="{{ route('settings') }}">Settings</a></li>
                    @else
                        <li><a href="{{ route('home') }}#explore">Explore Notes</a></li>
                        <li><a href="{{ route('home') }}#how-it-works">How It Works</a></li>
                        <li><a href="{{ route('login') }}">Log In</a></li>
                        <li><a href="{{ route('register') }}">Create an Account</a></li>
                    @endauth
                </ul>
            </nav>
        </div>

        <p class="footer__bottom">&copy; {{ date('Y') }} CampusNotes. Made for students.</p>
    </div>
</footer>
