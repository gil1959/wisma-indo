@extends('layouts.front')

@section('content')
@php
    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp
<div class="bg-slate-50 min-h-screen py-12">
    <div class="container mx-auto px-4 max-w-4xl">

        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div class="flex items-center gap-3">
                <i data-lucide="bell" class="w-8 h-8 text-[#0194F3]"></i>
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-800 flex items-center gap-2">
                        Notifikasi
                        @if($unreadCount > 0)
                            <span class="text-xs font-bold bg-red-500 text-white px-2.5 py-1 rounded-full">{{ $unreadCount }} Belum Dibaca</span>
                        @endif
                    </h1>
                </div>
            </div>

            @if($unreadCount > 0)
                <form action="{{ route('notifications.readAll') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0194F3] bg-blue-50 hover:bg-blue-100 border border-blue-200 px-4 py-2 rounded-xl transition">
                        <i data-lucide="check-check" class="w-4 h-4"></i> Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            @forelse($notifications as $notification)
                <a href="{{ route('user.notifications.show', $notification->id) }}" class="block p-5 border-b border-slate-100 hover:bg-slate-50 transition {{ $notification->unread() ? 'bg-blue-50/40' : '' }}">
                    <div class="flex gap-4 items-start">
                        @if(!empty($notification->data['image']))
                            <img src="{{ asset($notification->data['image']) }}" alt="{{ $notification->data['title'] ?? 'Notifikasi' }}" loading="lazy" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-slate-200">
                        @else
                            <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 {{ $notification->unread() ? 'bg-[#0194F3] text-white' : 'bg-slate-100 text-slate-500' }}">
                                <i data-lucide="mail" class="w-6 h-6"></i>
                            </div>
                        @endif
                        <div class="flex-grow min-w-0">
                            <div class="flex justify-between items-start gap-2 mb-1">
                                <h3 class="font-bold flex items-center gap-2 {{ $notification->unread() ? 'text-slate-900' : 'text-slate-700' }}">
                                    <span>{{ $notification->data['title'] ?? 'Pesan Baru' }}</span>
                                    @if($notification->unread())
                                        <span class="inline-block w-2 h-2 rounded-full bg-[#0194F3] shrink-0" title="Belum dibaca"></span>
                                    @endif
                                </h3>
                                <span class="text-xs text-slate-400 whitespace-nowrap">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-sm text-slate-500 line-clamp-2">
                                {{ \Illuminate\Support\Str::limit(trim(strip_tags($notification->data['message'] ?? '')), 180) }}
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="py-16 text-center">
                    <div class="w-20 h-20 mx-auto bg-slate-100 rounded-full flex items-center justify-center mb-4">
                        <i data-lucide="bell-off" class="w-10 h-10 text-slate-400"></i>
                    </div>
                    <p class="text-slate-500 font-medium">Belum ada notifikasi untuk Anda.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $notifications->links() }}
        </div>

    </div>
</div>
@endsection
