<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>QR Verification — Design Only (No Image)</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Background halos + soft grain */
    .bg-hero{position:fixed;inset:0;z-index:-2;
      background:
        radial-gradient(60rem 60rem at 10% 10%, rgba(59,130,246,.08), transparent 60%),
        radial-gradient(50rem 50rem at 90% 20%, rgba(5,150,105,.08), transparent 60%),
        radial-gradient(55rem 55rem at 50% 100%, rgba(99,102,241,.08), transparent 60%),
        linear-gradient(135deg,#f8fafc 0%,#ffffff 50%,#eef2ff 100%);
    }
    .grain:before{content:"";position:fixed;inset:-50%;z-index:-1;mix-blend-mode:multiply;
      background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' opacity='0.06' viewBox='0 0 200 200'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
      animation:shift 8s linear infinite;
    }
    @keyframes shift{to{transform:translate3d(10%,10%,0)}}
    @media (prefers-reduced-motion:reduce){.grain:before{animation:none}}
  </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
  <div class="bg-hero grain"></div>

  <main class="min-h-screen flex items-center justify-center p-6">
    <div class="relative w-full max-w-xl">

      <!-- Glow -->
      <div aria-hidden="true" class="pointer-events-none absolute -inset-0.5 rounded-3xl bg-gradient-to-r from-emerald-300/40 via-indigo-300/40 to-blue-300/40 blur-2xl"></div>

      <!-- CARD -->
      <section class="relative rounded-3xl border border-slate-200/80 bg-white/70 backdrop-blur-xl shadow-2xl">
        <!-- HEADER (SUCCESS) -->
        <header class="flex items-center gap-3 border-b border-slate-200/70 px-6 py-5">
          <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-4 ring-emerald-200/70">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none">
              <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
          <div class="min-w-0">
            <h1 class="truncate text-lg font-semibold tracking-tight text-slate-800">Product Verified</h1>
            <p class="text-xs text-slate-500">This QR code matches an authentic product record.</p>
          </div>
          <div class="ml-auto">
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
              <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Legit / Authentic
            </span>
          </div>
        </header>

        <!-- HEADER (ERROR) — replace block above with this if you want invalid state
        <header class="flex items-center gap-3 border-b border-slate-200/70 px-6 py-5">
          <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-4 ring-rose-200/70">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none">
              <path d="M6 18L18 6M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
          <div class="min-w-0">
            <h1 class="truncate text-lg font-semibold tracking-tight text-slate-800">Verification Failed</h1>
            <p class="text-xs text-slate-500">We couldn’t validate this QR code.</p>
          </div>
          <div class="ml-auto">
            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-700 ring-1 ring-rose-200">
              <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Invalid / Not Authentic
            </span>
          </div>
        </header>
        -->

        <!-- BODY (NO IMAGE) -->
        <div class="px-6 py-6">
          <!-- Trust badges row -->
          <div class="mb-5 flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-md bg-white px-2.5 py-1 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-200">
              <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Verified Signature
            </span>
            <span class="inline-flex items-center gap-1 rounded-md bg-white px-2.5 py-1 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-200">
              <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><path d="M12 6v6l4 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Immutable Record
            </span>
            <span class="inline-flex items-center gap-1 rounded-md bg-white px-2.5 py-1 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-200">
              <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><path d="M12 2l7 4v6c0 5.25-4.375 8.75-7 9-2.625-.25-7-3.75-7-9V6l7-4z" stroke="currentColor" stroke-width="1.7"/></svg>
              Tamper-evident
            </span>
          </div>

          <!-- Details panel -->
          <div class="rounded-2xl border border-emerald-200/60 bg-emerald-50/50 p-4 shadow-sm">
            <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 text-sm">
              <div>
                <dt class="text-slate-500">Product ID</dt>
                <dd class="font-medium text-slate-800 select-all">PROD-000123</dd>
              </div>
              <div>
                <dt class="text-slate-500">SKU</dt>
                <dd class="font-medium text-slate-800">SKU-AX9-22</dd>
              </div>
              <div class="sm:col-span-2">
                <dt class="text-slate-500">Name</dt>
                <dd class="font-semibold text-slate-900">Premium Wireless Headphones</dd>
              </div>
              <div>
                <dt class="text-slate-500">Price</dt>
                <dd class="font-medium text-slate-800">₱4,995.00</dd>
              </div>
              <div>
                <dt class="text-slate-500">Tax Rate</dt>
                <dd class="font-medium text-slate-800">12%</dd>
              </div>
            </dl>
          </div>

          
                   <!-- Fine print -->
          <p class="mt-4 text-[11px] leading-relaxed text-slate-500">
            Verified by <span class="font-semibold text-slate-600">POS Suite Authenticity System</span>.
          </p>
        </div>
      </section>
      <!-- /CARD -->
    </div>
  </main>
</body>
</html>
