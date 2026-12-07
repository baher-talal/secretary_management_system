<?php

namespace App\Http\Controllers;

use App\Support\{ModuleConfig, ModuleSchema};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Generic CRUD driven by config/modules.php */
class ModuleController extends Controller
{
    private function cfg(string $module): array
    {
        return ModuleConfig::get($module);
    }

    private function writable(array $c): void
    {
        abort_if($c['readonly'] ?? false, 403);
    }

    private function allow(string $module, string $action): void
    {
        abort_unless(auth()->user()->canDo($module, $action), 403, 'ليس لديك صلاحية لهذا الإجراء');
    }

    public function index(Request $r, string $module)
    {
        $c = $this->cfg($module);
        $q = ModuleConfig::filtered($c, $r);
        if ($with = ModuleConfig::with($c)) $q->with($with);

        return view('crud.index', ['key' => $module, 'c' => $c, 'rows' => $q->paginate(15)->withQueryString()]);
    }

    public function create(string $module)
    {
        $c = $this->cfg($module);
        $this->writable($c);
        $this->allow($module, 'create');
        return view('crud.form', ['key' => $module, 'c' => $c, 'fields' => $c['fields'], 'row' => new $c['model']]);
    }

    public function store(Request $r, string $module)
    {
        $c = $this->cfg($module);
        $this->writable($c);
        $this->allow($module, 'create');
        $data = $this->validated($r, $c, null);
        $this->extra($c, $data, null);

        $m = $c['model']::create($data);
        if (method_exists($m, 'afterStore')) $m->afterStore();

        return redirect()->route('module.index', $module)->with('ok', 'تم الحفظ بنجاح');
    }

    public function edit(string $module, int $id)
    {
        $c = $this->cfg($module);
        $this->writable($c);
        $this->allow($module, 'edit');
        return view('crud.form', ['key' => $module, 'c' => $c, 'fields' => $c['fields'], 'row' => ModuleConfig::query($c)->findOrFail($id)]);
    }

    public function update(Request $r, string $module, int $id)
    {
        $c = $this->cfg($module);
        $this->writable($c);
        $this->allow($module, 'edit');
        $m = ModuleConfig::query($c)->findOrFail($id);
        $data = $this->validated($r, $c, $id);
        $this->extra($c, $data, $id);
        $m->update($data);

        return redirect()->route('module.index', $module)->with('ok', 'تم التحديث بنجاح');
    }

    public function destroy(string $module, int $id)
    {
        $c = $this->cfg($module);
        $this->writable($c);
        $this->allow($module, 'delete');
        abort_if($c['model'] === \App\Models\User::class && $id === auth()->id(), 422, 'لا يمكنك حذف حسابك');
        ModuleConfig::query($c)->findOrFail($id)->delete();
        return back()->with('ok', 'تم الحذف');
    }

    private function extra(array $c, array $data, ?int $id): void
    {
        if (method_exists($c['model'], 'extraValidate') && ($err = $c['model']::extraValidate($data, $id))) {
            throw ValidationException::withMessages(['general' => $err]);
        }
    }

    private function validated(Request $r, array $c, ?int $id): array
    {
        $r->merge(ModuleSchema::normalize($r->all(), $c));
        $r->validate(ModuleSchema::rules($c, $id));

        return ModuleSchema::data($r->all(), $c, $r->user());
    }
}
