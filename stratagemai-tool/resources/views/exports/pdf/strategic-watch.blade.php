<!DOCTYPE html>
<html lang="fr">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Veille Stratégique - Strategic Watch</title>
    <style>
        @page {
            size: A4;
            margin: 20mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #1f2937;
            background-color: #ffffff;
        }

        /* Tailwind-like utility classes for PDF */
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .font-semibold { font-weight: 600; }
        .text-sm { font-size: 11px; }
        .text-lg { font-size: 16px; }
        .text-xl { font-size: 20px; }
        .text-2xl { font-size: 24px; }
        .text-blue-600 { color: #2563eb; }
        .text-blue-700 { color: #1d4ed8; }
        .text-blue-800 { color: #1e40af; }
        .text-gray-600 { color: #4b5563; }
        .text-gray-700 { color: #374151; }
        .text-gray-800 { color: #1f2937; }
        .text-gray-900 { color: #111827; }
        .bg-blue-50 { background-color: #eff6ff; }
        .bg-blue-600 { background-color: #2563eb; }
        .bg-gray-50 { background-color: #f9fafb; }
        .border { border: 1px solid #d1d5db; }
        .border-blue-600 { border-color: #2563eb; }
        .border-b { border-bottom: 1px solid #d1d5db; }
        .border-b-2 { border-bottom: 2px solid #d1d5db; }
        .border-dashed { border-style: dashed; }
        .rounded { border-radius: 4px; }
        .rounded-lg { border-radius: 8px; }
        .p-4 { padding: 16px; }
        .p-6 { padding: 24px; }
        .px-4 { padding-left: 16px; padding-right: 16px; }
        .py-2 { padding-top: 8px; padding-bottom: 8px; }
        .py-3 { padding-top: 12px; padding-bottom: 12px; }
        .py-4 { padding-top: 16px; padding-bottom: 16px; }
        .py-6 { padding-top: 24px; padding-bottom: 24px; }
        .px-6 { padding-left: 24px; padding-right: 24px; }
        .mb-2 { margin-bottom: 8px; }
        .mb-3 { margin-bottom: 12px; }
        .mb-4 { margin-bottom: 16px; }
        .mb-6 { margin-bottom: 24px; }
        .mb-8 { margin-bottom: 32px; }
        .mt-4 { margin-top: 16px; }
        .mt-6 { margin-top: 24px; }
        .mt-8 { margin-top: 32px; }
        .uppercase { text-transform: uppercase; }
        .leading-relaxed { line-height: 1.625; }
        .leading-tight { line-height: 1.25; }
        .page-break-avoid { page-break-inside: avoid; }
        .page-break-after-avoid { page-break-after: avoid; }
        
        /* Custom styles for better PDF rendering */
        .header-section {
            border: 2px solid #2563eb;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        }
        
        .logo-section {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
        }
        
        .stats-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        
        .stats-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            vertical-align: middle;
        }
        
        .beam-star {
            color: #2563eb;
            font-size: 16px;
            margin-right: 8px;
        }
    </style>
</head>

<body>
    <!-- Header Section -->
    <div class="header-section p-6 mb-8 page-break-after-avoid">
        <div style="display: table; width: 100%; margin-bottom: 20px;">
            <div style="display: table-cell; width: 50%; vertical-align: top; padding-right: 20px;">
                <div class="text-lg font-bold text-blue-800 mb-2">RÉPUBLIQUE DU CAMEROUN</div>
                <div class="text-sm text-gray-700 mb-3 italic">Paix - Travail - Patrie</div>
                <div class="text-lg font-bold text-blue-800 mb-2">PORT AUTONOME DE DOUALA (P.A.D)</div>
                <div class="text-sm text-gray-600 mb-1">DIRECTION GÉNÉRALE</div>
                <div class="text-sm text-gray-600">CENTRE DE LA DOCUMENTATION ET DES ARCHIVES</div>
            </div>
            <div style="display: table-cell; width: 50%; vertical-align: top; padding-left: 20px;">
                <div class="text-lg font-bold text-blue-800 mb-2">REPUBLIC OF CAMEROON</div>
                <div class="text-sm text-gray-700 mb-3 italic">Peace - Work - Fatherland</div>
                <div class="text-lg font-bold text-blue-800 mb-2">PORT AUTHORITY OF DOUALA (P.A.D)</div>
                <div class="text-sm text-gray-600 mb-1">HEAD OFFICE</div>
                <div class="text-sm text-gray-600">DOCUMENTATION AND ARCHIVES CENTER</div>
            </div>
        </div>
        
        <div class="text-center">
            <div class="logo-section p-4 rounded-lg">
                <div class="text-lg font-bold mb-1">PORT AUTONOME DE DOUALA</div>
                <div class="text-sm opacity-90">PORT AUTHORITY OF DOUALA</div>
            </div>
        </div>
    </div>

    <!-- Main Title -->
    <div class="text-center mb-6 page-break-after-avoid">
        <div class="text-2xl font-bold text-blue-800 uppercase mb-3">
            VEILLE STRATÉGIQUE DU {{ now()->format('d F Y') }}
        </div>
        <div class="text-lg text-gray-700">
            Strategic Watch of {{ now()->format('F d, Y') }}
        </div>
    </div>

    <!-- Introduction -->
    <div class="mb-8 leading-relaxed">
        <p class="mb-4">
            L'actualité de cette matinée du {{ now()->format('l d F Y') }} est marquée par la fluorescence de <span class="font-bold text-blue-800">{{ count($data) }}</span> faisceaux d'information stratégique collectés par notre système de veille automatisé. Ces données proviennent de sources diverses et couvrent les domaines politiques, économiques et sectoriels pertinents pour nos activités portuaires.
        </p>
        <p>
            The news of this morning, {{ now()->format('l, F d, Y') }}, is marked by the fluorescence of <span class="font-bold text-blue-800">{{ count($data) }}</span> strategic information beams collected by our automated monitoring system. This data comes from diverse sources and covers political, economic and sectoral areas relevant to our port activities.
        </p>
    </div>

    <!-- Statistics Section -->
    <div class="bg-gray-50 border rounded-lg p-6 mb-8 page-break-avoid">
        <div class="text-center mb-4">
            <div class="text-lg font-bold text-blue-800 uppercase">RÉSUMÉ STATISTIQUE / STATISTICAL SUMMARY</div>
        </div>
        <div class="stats-grid">
            <div class="stats-item">
                <div class="text-xl font-bold text-blue-800 mb-1">{{ count($data) }}</div>
                <div class="text-sm text-gray-600 uppercase font-semibold">Articles</div>
            </div>
            <div class="stats-item">
                <div class="text-xl font-bold text-blue-800 mb-1">{{ $data->where('sentiment', 'positive')->count() }}</div>
                <div class="text-sm text-gray-600 uppercase font-semibold">Positifs</div>
            </div>
            <div class="stats-item">
                <div class="text-xl font-bold text-blue-800 mb-1">{{ $data->where('sentiment', 'negative')->count() }}</div>
                <div class="text-sm text-gray-600 uppercase font-semibold">Négatifs</div>
            </div>
            <div class="stats-item">
                <div class="text-xl font-bold text-blue-800 mb-1">{{ $data->unique('source')->count() }}</div>
                <div class="text-sm text-gray-600 uppercase font-semibold">Sources</div>
            </div>
        </div>
    </div>

    <!-- Political News Section -->
    <div class="mb-8">
        <div class="border-b-2 border-dashed border-blue-600 pb-2 mb-6">
            <div class="text-lg font-bold text-blue-800 uppercase">ACTUALITÉ POLITIQUE / POLITICAL NEWS</div>
        </div>
        
        @php
            $politicalNews = $data->where('content_type', 'news')->where('sentiment', '!=', 'neutral')->take(3);
        @endphp
        
        @foreach($politicalNews as $index => $item)
        <div class="mb-6 page-break-avoid" style="padding-left: 20px; position: relative;">
            <div class="beam-star" style="position: absolute; left: 0; top: 0;">★</div>
            <div class="text-lg font-bold text-gray-800 mb-3 leading-tight">
                {{ $loop->iteration }}ème faisceau : {{ Str::limit($item->title, 80) }}
            </div>
            <div class="text-sm text-gray-700 leading-relaxed mb-3">
                {{ Str::limit($item->summary ?: $item->full_content, 300) }}
                @if($item->sentiment !== 'neutral')
                <br><br><span class="font-semibold text-blue-800">Analyse de sentiment :</span> {{ ucfirst($item->sentiment) }} 
                @endif
            </div>
            <div class="text-sm text-gray-600 italic">
                <span class="font-semibold text-gray-700">Source :</span> {{ $item->source }}
            </div>
        </div>
        @endforeach
    </div>

    <!-- Economic News Section -->
    <div class="mb-8">
        <div class="border-b-2 border-dashed border-blue-600 pb-2 mb-6">
            <div class="text-lg font-bold text-blue-800 uppercase">ACTUALITÉ ÉCONOMIQUE / ECONOMIC NEWS</div>
        </div>
        
        @php
            $economicNews = $data->where('content_type', 'news')->where('sentiment', 'neutral')->take(3);
        @endphp
        
        @foreach($economicNews as $index => $item)
        <div class="mb-6 page-break-avoid" style="padding-left: 20px; position: relative;">
            <div class="beam-star" style="position: absolute; left: 0; top: 0;">★</div>
            <div class="text-lg font-bold text-gray-800 mb-3 leading-tight">
                {{ $loop->iteration + 3 }}ème faisceau : {{ Str::limit($item->title, 80) }}
            </div>
            <div class="text-sm text-gray-700 leading-relaxed mb-3">
                {{ Str::limit($item->summary ?: $item->full_content, 300) }}
                @if($item->sentiment !== 'neutral')
                <br><br><span class="font-semibold text-blue-800">Analyse de sentiment :</span> {{ ucfirst($item->sentiment) }} 
                @endif
            </div>
            <div class="text-sm text-gray-600 italic">
                <span class="font-semibold text-gray-700">Source :</span> {{ $item->source }}
            </div>
        </div>
        @endforeach
    </div>

    <!-- Additional Content Section -->
    @if($data->count() > 6)
    <div class="mb-8">
        <div class="border-b-2 border-dashed border-blue-600 pb-2 mb-6">
            <div class="text-lg font-bold text-blue-800 uppercase">AUTRES INFORMATIONS STRATÉGIQUES / OTHER STRATEGIC INFORMATION</div>
        </div>
        
        @php
            $additionalNews = $data->skip(6)->take(3);
        @endphp
        
        @foreach($additionalNews as $index => $item)
        <div class="mb-6 page-break-avoid" style="padding-left: 20px; position: relative;">
            <div class="beam-star" style="position: absolute; left: 0; top: 0;">★</div>
            <div class="text-lg font-bold text-gray-800 mb-3 leading-tight">
                {{ $loop->iteration + 6 }}ème faisceau : {{ Str::limit($item->title, 80) }}
            </div>
            <div class="text-sm text-gray-700 leading-relaxed mb-3">
                {{ Str::limit($item->summary ?: $item->full_content, 300) }}
                @if($item->sentiment !== 'neutral')
                <br><br><span class="font-semibold text-blue-800">Analyse de sentiment :</span> {{ ucfirst($item->sentiment) }} 
                @endif
            </div>
            <div class="text-sm text-gray-600 italic">
                <span class="font-semibold text-gray-700">Source :</span> {{ $item->source }}
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <!-- Footer -->
    <div class="mt-8 pt-4 border-t text-center text-sm text-gray-600">
        <div class="mb-2">
            Document généré le {{ now()->format('d F Y \à H:i') }} par le système de veille stratégique du Port Autonome de Douala
        </div>
        <div>
            Document generated on {{ now()->format('F d, Y \a\t g:i A') }} by the strategic monitoring system of the Port Authority of Douala
        </div>
    </div>
</body>

</html>
