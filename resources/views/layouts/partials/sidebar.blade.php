{{-- Every link is wrapped in @can so each role only sees what it may open. --}}
<ul class="nav nav-pills flex-column gap-1">
    @can('dashboard.view')
        <x-nav-link route="dashboard" icon="speedometer2" :label="__('app.nav.dashboard')" />
    @endcan
</ul>

@can('appointments.book-own')
    <h3 class="h6 text-uppercase text-body-secondary small mt-3 mb-2 px-2">{{ __('app.nav.donor_portal') }}</h3>
    <ul class="nav nav-pills flex-column gap-1">
        <x-nav-link route="my.eligibility" icon="heart-pulse" :label="__('app.nav.my_eligibility')" />
        <x-nav-link route="my.appointments.index" active="my.appointments.*" icon="calendar-check" :label="__('app.nav.my_appointments')" />
        @can('donations.view-own')
            <x-nav-link route="my.donations.index" icon="droplet" :label="__('app.nav.my_donations')" />
        @endcan
        <x-nav-link route="my.profile.edit" icon="person-vcard" :label="__('app.nav.my_donor_profile')" />
    </ul>
@endcan

@canany(['donors.view', 'appointments.view-all', 'donations.view-all', 'screenings.record'])
    <h3 class="h6 text-uppercase text-body-secondary small mt-3 mb-2 px-2">{{ __('app.nav.donors_section') }}</h3>
    <ul class="nav nav-pills flex-column gap-1">
        @can('donors.view')
            <x-nav-link route="donors.index" active="donors.*" icon="people-fill" :label="__('app.nav.donors')" />
        @endcan
        @can('appointments.view-all')
            <x-nav-link route="appointments.index" active="appointments.*" icon="calendar-week" :label="__('app.nav.appointments')" />
        @endcan
        @can('donations.view-all')
            <x-nav-link route="donations.index" active="donations.*" icon="droplet-fill" :label="__('app.nav.donations')" />
        @endcan
        @can('screenings.record')
            <x-nav-link route="screenings.index" active="screenings.*" icon="clipboard2-pulse" :label="__('app.nav.screenings')" />
        @endcan
    </ul>
@endcanany

@canany(['inventory.view', 'requests.view'])
    <h3 class="h6 text-uppercase text-body-secondary small mt-3 mb-2 px-2">{{ __('app.nav.inventory_section') }}</h3>
    <ul class="nav nav-pills flex-column gap-1">
        @can('inventory.view')
            <x-nav-link route="blood-units.index" active="blood-units.index" icon="box-seam" :label="__('app.nav.inventory')" />
            <x-nav-link route="blood-units.stock" icon="grid-3x3" :label="__('app.nav.stock')" />
        @endcan
        @can('requests.view')
            <x-nav-link route="blood-requests.index" active="blood-requests.*" icon="clipboard2-heart" :label="__('app.nav.blood_requests')" />
        @endcan
    </ul>
@endcanany

@canany(['drives.view', 'hospitals.view', 'inventory.view', 'reports.view', 'webservices.demo'])
    <h3 class="h6 text-uppercase text-body-secondary small mt-3 mb-2 px-2">{{ __('app.nav.blood_bank') }}</h3>
    <ul class="nav nav-pills flex-column gap-1">
        @can('drives.view')
            <x-nav-link route="blood-drives.index" active="blood-drives.*" icon="calendar-heart" :label="__('app.nav.blood_drives')" />
        @endcan
        @can('hospitals.view')
            <x-nav-link route="hospitals.index" active="hospitals.*" icon="hospital" :label="__('app.nav.hospitals')" />
        @endcan
        @can('inventory.view')
            <x-nav-link route="blood-types.index" icon="droplet-half" :label="__('app.nav.blood_types')" />
        @endcan
        @can('reports.view')
            <x-nav-link route="reports.index" icon="bar-chart-line" :label="__('app.nav.reports')" />
        @endcan
        @can('webservices.demo')
            <x-nav-link route="webservices.demo" icon="arrow-left-right" :label="__('app.nav.webservices')" />
        @endcan
    </ul>
@endcanany

@canany(['users.manage', 'roles.manage'])
    <h3 class="h6 text-uppercase text-body-secondary small mt-3 mb-2 px-2">{{ __('app.nav.administration') }}</h3>
    <ul class="nav nav-pills flex-column gap-1">
        @can('users.manage')
            <x-nav-link route="users.index" active="users.*" icon="people" :label="__('app.nav.users')" />
        @endcan
        @can('roles.manage')
            <x-nav-link route="roles.index" active="roles.*" icon="shield-lock" :label="__('app.nav.roles')" />
        @endcan
    </ul>
@endcanany

<ul class="nav nav-pills flex-column gap-1 mt-3 border-top pt-3">
    @can('profile.manage-own')
        <x-nav-link route="profile.edit" icon="person-gear" :label="__('app.nav.profile')" />
    @endcan
</ul>
