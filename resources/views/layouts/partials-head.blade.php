{{-- <head> compartilhado + bootstrap de window.CD para todos os layouts. --}}
<meta charset="UTF-8" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#465fff" />
<title>{{ isset($pageTitle) && $pageTitle ? $pageTitle . ' · ' : '' }}Portaria — Gestão de condomínio</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    // Dados canônicos compartilhados com os stores do Alpine
    // (espelha condominium/react src/data + src/stores).
    window.CD = {
        condo: @json(\App\Support\CdData::condo()),
        units: @json(\App\Support\CdData::units()),
        people: @json(\App\Support\CdData::people()),
        areas: @json(\App\Support\CdData::areas()),
        dues: @json(\App\Support\CdData::dues()),
        bookings: @json(\App\Support\CdData::bookings()),
        assemblies: @json(\App\Support\CdData::assemblies()),
        tickets: @json(\App\Support\CdData::tickets()),
        entries: @json(\App\Support\CdData::entries()),
        notices: @json(\App\Support\CdData::notices()),
        documents: @json(\App\Support\CdData::documents()),
        competences: @json(\App\Support\CdData::competences()),
        currentCompetence: @json(\App\Support\CdData::currentCompetence()),
        closedCompetence: @json(\App\Support\CdData::closedCompetence()),
        unitKinds: @json(\App\Support\CdData::UNIT_KINDS),
        personRoles: @json(\App\Support\CdData::PERSON_ROLES),
        dueStatuses: @json(\App\Support\CdData::DUE_STATUSES),
        bookingStatuses: @json(\App\Support\CdData::BOOKING_STATUSES),
        ticketStatuses: @json(\App\Support\CdData::TICKET_STATUSES),
        priorities: @json(\App\Support\CdData::PRIORITIES),
        ticketKinds: @json(\App\Support\CdData::TICKET_KINDS),
        noticeCategories: @json(\App\Support\CdData::NOTICE_CATEGORIES),
        slaDays: @json(\App\Support\CdData::SLA_DAYS),
        homeSeeds: @json(\App\Support\CdData::HOME_SEEDS),
        howSteps: @json(\App\Support\CdData::HOW_STEPS),
        contactChannels: @json(\App\Support\CdData::CONTACT_CHANNELS),
        user: @json(session('user')),
        demo: { email: @json(\App\Support\MockUsers::DEMO_EMAIL), password: @json(\App\Support\MockUsers::DEMO_PASSWORD) },
    };
</script>
@stack('head')
