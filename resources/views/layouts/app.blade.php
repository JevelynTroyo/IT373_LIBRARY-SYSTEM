<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Library System')</title>
    <link rel="stylesheet" href="{{ asset('css/pico.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
</head>

<body>
    <header class="site-header">
        <nav class="library-nav container" aria-label="Primary navigation">
            <a class="nav-brand" href="{{ route('books.index') }}">Library System</a>

            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-menu">
                <span class="nav-toggle-line"></span>
                <span class="nav-toggle-line"></span>
                <span class="nav-toggle-line"></span>
                <span class="nav-toggle-label">Menu</span>
            </button>

            <div class="nav-menu" id="nav-menu">
                <div class="nav-primary">
                    <a class="nav-link {{ request()->routeIs('books.index') ? 'nav-link-active' : '' }}"
                        href="{{ route('books.index') }}">Catalog</a>

                    @auth
                        <a class="nav-link {{ request()->routeIs('my.loans') ? 'nav-link-active' : '' }}"
                            href="{{ route('my.loans') }}">My loans</a>
                        <a class="nav-link {{ request()->routeIs('my.reservations') ? 'nav-link-active' : '' }}"
                            href="{{ route('my.reservations') }}">Reservations</a>
                        <a class="nav-link {{ request()->routeIs('notifications.index') ? 'nav-link-active' : '' }}"
                            href="{{ route('notifications.index') }}">
                            Notifications
                            @php($unreadCount = auth()->user()->unreadNotifications()->count())
                            @if ($unreadCount > 0)
                                <span class="notification-badge">{{ $unreadCount }}</span>
                            @endif
                        </a>
                    @endauth

                    @if (auth()->check() && auth()->user()->isAdmin())
                        <details class="nav-dropdown admin-dropdown">
                            <summary class="nav-dropdown-summary" aria-expanded="false">Admin</summary>
                            <div class="nav-dropdown-panel">
                                <a class="{{ request()->routeIs('admin', 'dashboard') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('admin') }}">Dashboard</a>
                                <a class="{{ request()->routeIs('books.create') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('books.create') }}">Add Book</a>
                                <a class="{{ request()->routeIs('categories.index', 'categories.store', 'categories.update', 'categories.destroy') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('categories.index') }}">Manage Categories</a>
                                <a class="{{ request()->routeIs('members.*') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('members.index') }}">Manage Users</a>
                                <a class="{{ request()->routeIs('loans.index', 'loans.checkout', 'loans.store') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('loans.index') }}">Circulation</a>
                                <a class="{{ request()->routeIs('copies.index', 'copies.store', 'copies.update', 'copies.qr') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('copies.index') }}">Inventory</a>
                                <a class="{{ request()->routeIs('dashboard') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('dashboard') }}">Reports</a>
                                <a class="{{ request()->routeIs('audit.index') ? 'dropdown-link-active' : '' }}"
                                    href="{{ route('audit.index') }}">Audit log</a>
                            </div>
                        </details>
                    @endif
                </div>

                <div class="nav-account">
                    @auth
                        <details class="nav-dropdown user-dropdown">
                            <summary class="nav-user-summary" aria-expanded="false">
                                <span class="nav-user-name">{{ auth()->user()->name }}</span>
                                <span class="nav-role-badge">{{ auth()->user()->isAdmin() ? 'Admin' : 'User' }}</span>
                            </summary>
                            <div class="nav-dropdown-panel nav-user-panel">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit">Sign out</button>
                                </form>
                            </div>
                        </details>
                    @else
                        <a class="nav-link {{ request()->routeIs('login') ? 'nav-link-active' : '' }}"
                            href="{{ route('login') }}">Sign in</a>
                        <a class="nav-link {{ request()->routeIs('register') ? 'nav-link-active' : '' }}"
                            href="{{ route('register') }}">Register</a>
                    @endauth
                </div>
            </div>
        </nav>
    </header>
    <main class="container">
        @if (session('success'))
            <article role="alert">{{ session('success') }}</article>
        @endif
        @if ($errors->any())
            <article role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </article>
        @endif
        @yield('content')
    </main>

    <dialog id="confirm-delete-dialog" class="confirm-delete-dialog" aria-labelledby="confirm-delete-title" aria-describedby="confirm-delete-message">
        <div class="confirm-delete-content">
            <h2 id="confirm-delete-title">Confirm deletion</h2>
            <p id="confirm-delete-message"></p>
            <div class="confirm-delete-actions">
                <button type="button" id="confirm-delete-cancel" class="confirm-delete-cancel">Cancel</button>
                <button type="submit" id="confirm-delete-submit" class="confirm-delete-submit">Yes, delete</button>
            </div>
        </div>
    </dialog>

    <script>
        document.querySelectorAll('.nav-dropdown').forEach((dropdown) => {
            const summary = dropdown.querySelector(':scope > summary');

            summary?.addEventListener('click', () => {
                window.requestAnimationFrame(() => {
                    summary.setAttribute('aria-expanded', dropdown.open ? 'true' : 'false');
                });
            });

            dropdown.addEventListener('toggle', () => {
                summary?.setAttribute('aria-expanded', dropdown.open ? 'true' : 'false');
            });
        });

        document.addEventListener('click', (event) => {
            document.querySelectorAll('.nav-dropdown[open]').forEach((dropdown) => {
                if (!dropdown.contains(event.target)) {
                    dropdown.removeAttribute('open');
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll('.nav-dropdown[open]').forEach((dropdown) => {
                    dropdown.removeAttribute('open');
                    dropdown.querySelector(':scope > summary')?.focus();
                });
            }
        });

        const menuToggle = document.querySelector('.nav-toggle');
        const navMenu = document.querySelector('#nav-menu');

        menuToggle?.addEventListener('click', () => {
            const isOpen = navMenu.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        const deleteDialog = document.querySelector('#confirm-delete-dialog');
        const deleteMessage = document.querySelector('#confirm-delete-message');
        const deleteCancel = document.querySelector('#confirm-delete-cancel');
        const deleteSubmit = document.querySelector('#confirm-delete-submit');
        let pendingDeleteFormId = null;

        const closeDeleteDialog = () => {
            if (deleteDialog?.open) {
                deleteDialog.close();
            }
            pendingDeleteFormId = null;
            deleteSubmit?.removeAttribute('form');
        };

        document.querySelectorAll('.js-confirm-delete').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                pendingDeleteFormId = trigger.dataset.deleteForm;
                const itemTitle = trigger.dataset.deleteTitle || 'this item';
                const itemType = trigger.dataset.deleteType || 'item';
                deleteMessage.textContent = `Are you sure you want to delete "${itemTitle}"? This cannot be undone.`;
                deleteSubmit.setAttribute('form', pendingDeleteFormId);
                deleteDialog.showModal();
                deleteCancel.focus();
            });
        });

        deleteCancel?.addEventListener('click', closeDeleteDialog);

        deleteDialog?.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeDeleteDialog();
        });

        deleteDialog?.addEventListener('click', (event) => {
            const rect = deleteDialog.getBoundingClientRect();
            const outside = event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom;
            if (outside) {
                closeDeleteDialog();
            }
        });
    </script>
</body>

</html>
