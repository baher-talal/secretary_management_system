@extends('layout')
@section('title', 'التقارير')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-graph-up" aria-hidden="true"></i> التقارير</h1>
  <form class="d-flex flex-wrap gap-2" method="get">
    @if($departments->isNotEmpty())
      <label class="visually-hidden" for="dept">الإدارة</label>
      <select class="form-select w-auto" id="dept" name="department"><option value="">كل الإدارات</option>
        @foreach($departments as $d)<option value="{{ $d->id }}" @selected($deptId === $d->id)>{{ $d->name }}</option>@endforeach</select>
    @endif
    <label class="visually-hidden" for="month">الشهر</label>
    <input type="month" class="form-control w-auto" id="month" name="month" value="{{ $month }}">
    <button class="btn btn-outline-secondary">عرض</button>
  </form>
</div>

@php
  $q = ['month' => $month, 'department' => $deptId];
@endphp
<div class="d-flex flex-wrap gap-2 mb-3">
  @if(auth()->user()->hasPermission('reports.export'))
  <a class="btn btn-success" href="{{ route('reports.export', $q) }}"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> تصدير Excel</a>
  <a class="btn btn-danger" href="{{ route('reports.print', $q) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> طباعة / PDF</a>
  @endif
</div>

@php
  $taskLabels = ['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة'];
  $apptLabels = ['scheduled' => 'مجدولة', 'done' => 'تمت', 'cancelled' => 'ملغاة'];
  $taskValues = [];
  foreach (array_keys($taskLabels) as $k) { $taskValues[] = (int) ($taskStatus[$k] ?? 0); }
  $apptValues = [];
  foreach (array_keys($apptLabels) as $k) { $apptValues[] = (int) ($apptStatus[$k] ?? 0); }
  $chartTasks = ['type' => 'doughnut', 'labels' => array_values($taskLabels), 'values' => $taskValues];
  $chartAppts = ['type' => 'doughnut', 'labels' => array_values($apptLabels), 'values' => $apptValues];
  $chartDone = ['type' => 'bar', 'labels' => array_column($perUser, 'name'), 'values' => array_column($perUser, 'tasks_done'), 'label' => 'المهام المكتملة'];
@endphp
<div class="row g-3 mb-3">
  <div class="col-md-6"><div class="card card-body"><h2 class="h6">المهام حسب الحالة</h2>
    <div class="chart-box"><div data-chart="{{ json_encode($chartTasks) }}" role="img" aria-label="رسم بياني للمهام حسب الحالة"></div></div></div></div>
  <div class="col-md-6"><div class="card card-body"><h2 class="h6">المواعيد حسب الحالة</h2>
    <div class="chart-box"><div data-chart="{{ json_encode($chartAppts) }}" role="img" aria-label="رسم بياني للمواعيد حسب الحالة"></div></div></div></div>
  <div class="col-12"><div class="card card-body"><h2 class="h6">المهام المكتملة لكل موظف</h2>
    <div class="chart-box"><div data-chart="{{ json_encode($chartDone) }}" role="img" aria-label="رسم بياني للمهام المكتملة لكل موظف"></div></div></div></div>
</div>

<div class="card"><div class="card-header">أداء الموظفين — {{ $month }}</div>
<div class="table-responsive"><table class="table m-0"><thead><tr><th scope="col">رقم الموظف</th><th scope="col">الموظف</th><th scope="col">المهام</th><th scope="col">المكتملة</th><th scope="col">المتأخرة</th><th scope="col">مواعيد الشهر</th></tr></thead><tbody>
@foreach($perUser as $u)
  <tr><td>{{ $u['employee_number'] }}</td><td>{{ $u['name'] }}</td><td>{{ $u['tasks_total'] }}</td><td>{{ $u['tasks_done'] }}</td><td>{{ $u['tasks_overdue'] }}</td><td>{{ $u['appointments'] }}</td></tr>
@endforeach
</tbody></table></div></div>
@endsection
@push('scripts')
<script src="{{ asset('js/charts.js') }}?v={{ filemtime(public_path('js/charts.js')) }}"></script>
@endpush
