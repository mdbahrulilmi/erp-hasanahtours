<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#033835">

    <title>@yield('title', 'Dashboard') — Hasanah One</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        #sidebarNav {
            overscroll-behavior: contain;
        }

        #appSidebar {
            will-change: transform;
        }

        @media (min-width: 1024px) {
            #appSidebar {
                will-change: auto;
            }
        }
    </style>

    @stack('styles')
</head>

<body class="bg-[#f3f7f6] text-[#0f2422] antialiased">

    <div class="min-h-screen flex">

        @include('partials.sidebar')

        <div class="flex-1 flex flex-col min-w-0 min-h-screen">

            @include('partials.topbar')

            <main class="flex-1 min-w-0 p-3 sm:p-5 lg:p-6 xl:p-8">
                @yield('content')
            </main>

        </div>

    </div>

    @stack('scripts')

</body>
</html> 
