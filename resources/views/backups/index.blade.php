@extends('layout')
@section('title', 'النسخ الاحتياطي')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 m-0"><i class="bi bi-database" aria-hidden="true"></i> النسخ الاحتياطي</h1>
  @if(auth()->user()->canDo('backups', 'create'))
    <form method="post" action="{{ route('backups.store') }}" data-busy="جارٍ إنشاء النسخة، لحظات...">@csrf
      <button class="btn btn-primary"><i class="bi bi-backup" aria-hidden="true"></i> إنشاء نسخة الآن</button>
    </form>
  @endif
</div>

<div class="alert alert-info">
  <div>تُؤخذ نسخ تلقائية يومياً الساعة <strong>{{ implode(' و ', $times) }}</strong> (تحتاج تشغيل الجدولة على السيرفر) وتُحذف النسخ الأقدم من <strong>{{ $keepDays }}</strong> يوماً.</div>
  <div class="small mt-1">مكان الحفظ: <code dir="ltr">{{ $directory }}</code></div>
  <div class="small mt-1">النسخة تحتوي قاعدة البيانات وملفات المستندات والمرفقات — احفظها في مكان آمن (يُفضّل قرص خارجي أو مجلد شبكة). الاستعادة من سطر الأوامر: <code dir="ltr">php artisan secretary:restore backup-YYYYMMDD-HHMMSS.zip</code></div>
</div>

<div class="card"><div class="table-responsive">
  <table class="table table-hover align-middle m-0">
    <thead class="table-light"><tr><th scope="col">الملف</th><th scope="col">الحجم</th><th scope="col">التاريخ</th><th scope="col"><span class="visually-hidden">إجراءات</span></th></tr></thead>
    <tbody>
    @forelse($backups as $b)
      <tr>
        <td dir="ltr" class="text-end">{{ $b['name'] }}</td>
        <td>{{ number_format($b['size'] / 1048576, 2) }} MB</td>
        <td>{{ date('Y-m-d H:i', $b['time']) }}</td>
        <td class="text-nowrap">
          @if(auth()->user()->canDo('backups', 'download'))
            <a class="btn btn-sm btn-outline-primary" href="{{ route('backups.download', $b['name']) }}" aria-label="تنزيل"><i class="bi bi-download" aria-hidden="true"></i></a>
          @endif
          @if(auth()->user()->canDo('backups', 'delete'))
            <form class="d-inline" method="post" action="{{ route('backups.destroy', $b['name']) }}" data-confirm="حذف هذه النسخة؟">@csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger" aria-label="حذف"><i class="bi bi-trash" aria-hidden="true"></i></button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-center text-muted py-4">لا توجد نسخ احتياطية بعد</td></tr>
    @endforelse
    </tbody>
  </table>
</div></div>
@endsection
