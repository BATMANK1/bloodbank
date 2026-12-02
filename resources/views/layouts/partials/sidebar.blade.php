{{-- Every link is wrapped in @can so each role only sees what it may open. --}}
<ul class="nav nav-pills flex-column gap-1">
    @can('dashboard.view')
        <x-nav-link route="dashboard" icon="speedometer2" :label="__('app.nav.dashboard')" />
    @endcan
    @can('profile.manage-own')
        <x-nav-link route="profile.edit" icon="person-gear" :label="__('app.nav.profile')" />
    @endcan
</ul>
