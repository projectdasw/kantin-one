@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --cust-bg: #f5f7fb;
            --cust-surface: #ffffff;
            --cust-border: #e6ebf2;
            --cust-border-strong: #cfd8e3;
            --cust-text: #0f172a;
            --cust-muted: #64748b;
            --cust-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 14px rgba(15, 23, 42, 0.04);
            --cust-shadow-md: 0 8px 24px rgba(15, 23, 42, 0.08);
        }

        .cust-shell {
            min-height: 100vh;
            background: var(--cust-bg);
            color: var(--cust-text);
            padding-bottom: 4rem;
        }

        .cust-navbar-wrap {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--cust-border);
        }

        .cust-brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            font-size: 0.95rem;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        }

        .cust-nav-link {
            color: #475569;
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 10px;
            padding: 0.45rem 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .cust-nav-link:hover {
            background: #f1f5f9;
            color: var(--cust-text);
        }

        .cust-nav-link.active {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
        }

        .cust-cart-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 0.9rem;
            border-radius: 999px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .cust-cart-btn:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.32);
        }

        .cust-card {
            background: var(--cust-surface);
            border: 1px solid var(--cust-border);
            border-radius: 18px;
            box-shadow: var(--cust-shadow-sm);
        }

        .cust-card-hover {
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        }

        .cust-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: var(--cust-shadow-md);
            border-color: var(--cust-border-strong);
        }

        .cust-tenant-card {
            cursor: pointer;
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        }

        .cust-tenant-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--cust-shadow-md);
            border-color: #93c5fd;
        }

        .cust-tenant-card.is-selected {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14), var(--cust-shadow-sm);
            background: #f8fbff;
        }

        .cust-card-media {
            width: 100%;
            height: 165px;
            object-fit: cover;
            border-top-left-radius: 17px;
            border-top-right-radius: 17px;
            background: #eef2f6;
        }

        .cust-empty {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            padding: 2.5rem 1.25rem;
            text-align: center;
        }

        .cust-pill {
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.4rem 0.95rem;
            transition: all 0.15s ease;
        }

        .cust-page-icon {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .cust-sticky-bar {
            position: sticky;
            bottom: 16px;
            z-index: 20;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--cust-border);
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
        }

        .cust-qty-box {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            background: #f8fafc;
            border: 1px solid var(--cust-border);
            border-radius: 999px;
            padding: 0.2rem 0.35rem;
        }

        .cust-qty-btn {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            font-size: 0.78rem;
        }

        .cust-stepper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .cust-step-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.28rem 0.7rem;
            border-radius: 999px;
            background: #eef2f6;
            color: #64748b;
        }

        .cust-step-pill.active {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .cust-step-pill.done {
            background: #ecfdf5;
            color: #047857;
        }

        @media (max-width: 575.98px) {
            .cust-card-media {
                height: 145px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="cust-shell">
        <div class="cust-navbar-wrap">
            @include('partials.customer.navbar')
        </div>

        <main class="container px-3 px-md-4 pt-4">
            @yield('customer-content')
        </main>
    </div>
@endsection
