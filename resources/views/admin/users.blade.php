@extends('layouts.app')

@section('title', 'Users — CampusNotes Admin')

@section('content')
    <div class="container page">
        @include('admin._nav', ['title' => 'Users', 'lead' => 'Suspend or reactivate accounts and choose who else can administer CampusNotes.'])

        <form class="filters filters--compact" method="GET" action="{{ route('admin.users.index') }}" role="search" aria-label="Search users">
            <x-field label="Search" for="search" class="filters__search">
                <input class="field__input field__input--icon" type="search" id="search" name="search" value="{{ $search }}" placeholder="Name or email" autocomplete="off">
                <x-icon name="search" class="field__leading-icon" />
            </x-field>

            <div class="filters__actions">
                <x-button type="submit">Search</x-button>
                @if ($search !== '')
                    <x-button :href="route('admin.users.index')" variant="ghost">Clear</x-button>
                @endif
            </div>
        </form>

        @if ($errors->any())
            <x-notice tone="error" class="page__notice" role="alert">{{ $errors->first() }}</x-notice>
        @endif

        @if ($users->isEmpty())
            <div class="empty-state">
                <span class="icon-tile icon-tile--blue"><x-icon name="users" /></span>
                <h2 class="empty-state__title">No accounts found</h2>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="visually-hidden">Accounts</caption>
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Notes</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td data-label="Name">
                                    <span class="data-table__strong">{{ $account->name }}</span>
                                    <span class="data-table__sub">{{ $account->email }}{{ $account->studentSummary() !== '' ? ' · '.$account->studentSummary() : '' }}</span>
                                </td>
                                <td data-label="Role">{{ $account->roleLabel() }}</td>
                                <td data-label="Status">
                                    @if ($account->isSuspended())
                                        <x-status-badge status="removed" label="Suspended" />
                                    @else
                                        <x-status-badge status="published" label="Active" />
                                    @endif
                                </td>
                                <td data-label="Notes">{{ $account->resources_count }}</td>
                                <td data-label="Actions">
                                    @if ($account->is(auth()->user()))
                                        <span class="data-table__sub">This is you</span>
                                    @else
                                        <div class="inline-form">
                                            <form method="POST" action="{{ route('admin.users.update', $account) }}" @unless ($account->isSuspended()) data-confirm="Suspend {{ $account->name }}? They will be signed out and unable to log in." @endunless>
                                                @csrf
                                                @method('PATCH')
                                                @if ($account->isSuspended())
                                                    <x-button type="submit" name="action" value="activate" variant="secondary" size="sm">Reactivate<span class="visually-hidden"> {{ $account->name }}</span></x-button>
                                                @else
                                                    <x-button type="submit" name="action" value="suspend" variant="danger" size="sm">Suspend<span class="visually-hidden"> {{ $account->name }}</span></x-button>
                                                @endif
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.update', $account) }}" data-confirm="{{ $account->isAdmin() ? 'Remove administrator access from '.$account->name.'?' : 'Give '.$account->name.' full administrator access?' }}">
                                                @csrf
                                                @method('PATCH')
                                                @if ($account->isAdmin())
                                                    <x-button type="submit" name="action" value="make-student" variant="ghost" size="sm">Make student<span class="visually-hidden"> ({{ $account->name }})</span></x-button>
                                                @else
                                                    <x-button type="submit" name="action" value="make-admin" variant="ghost" size="sm">Make admin<span class="visually-hidden"> ({{ $account->name }})</span></x-button>
                                                @endif
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pager :paginator="$users" label="User pages" />
        @endif
    </div>
@endsection
