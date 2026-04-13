@php
    $initialToasts = [];

    if (session('success')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('success')];
    }

    if (session('error')) {
        $initialToasts[] = ['type' => 'error', 'message' => session('error')];
    }

    if (session('status')) {
        $initialToasts[] = ['type' => 'info', 'message' => session('status')];
    }

    if ($errors->any()) {
        foreach (array_slice($errors->all(), 0, 3) as $errorMessage) {
            $initialToasts[] = ['type' => 'error', 'message' => $errorMessage];
        }
    }
@endphp

<div
    id="app-toast-container"
    data-initial-toasts='@json($initialToasts)'
    class="pointer-events-none fixed bottom-6 right-6 z-[100] flex max-w-sm flex-col gap-2"></div>
