<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تقرير {{ $month }}</title>
<link href="{{ asset('css/vendor/bootstrap.rtl.min.css') }}?v={{ filemtime(public_path('css/vendor/bootstrap.rtl.min.css')) }}" rel="stylesheet">
<link href="{{ asset('css/vendor/icons.css') }}?v={{ filemtime(public_path('css/vendor/icons.css')) }}" rel="stylesheet">
<link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
<link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
</head>
<body class="print-page p-4" data-autoprint>
<h1 class="h4">تقرير الأداء — {{ $month }}</h1>
<p class="text-muted">{{ now()->format('Y-m-d H:i') }}</p>

<h2 class="h6 mt-4">المهام حسب الحالة</h2>
<table class="table table-sm w-auto"><tbody>
@foreach(['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة'] as $k => $l)<tr><td>{{ $l }}</td><td>{{ $taskStatus[$k] ?? 0 }}</td></tr>@endforeach
</tbody></table>

<h2 class="h6 mt-4">المواعيد حسب الحالة</h2>
<table class="table table-sm w-auto"><tbody>
@foreach(['scheduled' => 'مجدولة', 'done' => 'تمت', 'cancelled' => 'ملغاة'] as $k => $l)<tr><td>{{ $l }}</td><td>{{ $apptStatus[$k] ?? 0 }}</td></tr>@endforeach
</tbody></table>

<h2 class="h6 mt-4">أداء الموظفين</h2>
<table class="table table-bordered"><thead><tr><th>رقم الموظف</th><th>الموظف</th><th>المهام</th><th>المكتملة</th><th>المتأخرة</th><th>مواعيد الشهر</th></tr></thead><tbody>
@foreach($perUser as $u)<tr><td>{{ $u['employee_number'] }}</td><td>{{ $u['name'] }}</td><td>{{ $u['tasks_total'] }}</td><td>{{ $u['tasks_done'] }}</td><td>{{ $u['tasks_overdue'] }}</td><td>{{ $u['appointments'] }}</td></tr>@endforeach
</tbody></table>
<script src="{{ asset('js/core.js') }}?v={{ filemtime(public_path('js/core.js')) }}"></script>
</body>
</html>
