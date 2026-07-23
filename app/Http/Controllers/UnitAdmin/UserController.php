<?php

namespace App\Http\Controllers\UnitAdmin;

use App\Http\Controllers\Concerns\ManagesUserProfile;
use App\Http\Controllers\Controller;
use App\Models\UnitView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * A unit admin manages clinical staff, but only within the units they hold
 * (their own user_units). Every action is scoped to those units, and edits
 * never touch a user's assignments in units outside that scope.
 */
class UserController extends Controller
{
    use ManagesUserProfile;

    /** The units the signed-in unit admin manages. */
    private function managedUnits(): Collection
    {
        return Auth::user()->units()->with('unitTemplate', 'institution')->orderBy('name')->get();
    }

    private function managedUnitIds(): Collection
    {
        return Auth::user()->units()->pluck('units.id');
    }

    /** Views that live under the admin's units. */
    private function managedViews(Collection $unitIds): Collection
    {
        return UnitView::whereIn('unit_id', $unitIds)
            ->with('unit', 'viewTemplate')
            ->get();
    }

    /** Guard: the target must be a clinical user who shares at least one of my units. */
    private function authorizeTarget(User $user): void
    {
        abort_if($user->role !== 'user', 403, 'You can only manage clinical staff.');

        $overlap = $user->units->pluck('id')->intersect($this->managedUnitIds());
        abort_if($overlap->isEmpty(), 403, 'This user is not in one of your units.');
    }

    // -----------------------------------------------------------------------

    public function index()
    {
        $unitIds = $this->managedUnitIds();

        $users = User::where('role', 'user')
            ->whereHas('units', fn ($q) => $q->whereIn('units.id', $unitIds))
            ->with(['units' => fn ($q) => $q->whereIn('units.id', $unitIds)])
            ->orderBy('name')
            ->get();

        $units = $this->managedUnits();

        return view('unit-admin.users.index', compact('users', 'units'));
    }

    public function create()
    {
        $units = $this->managedUnits();
        $views = $this->managedViews($units->pluck('id'));

        return view('unit-admin.users.create', compact('units', 'views'));
    }

    public function store(Request $request)
    {
        $request->validate(array_merge([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
        ], $this->profileFieldRules()));

        $user = User::create(array_merge([
            'name'           => $request->name,
            'email'          => $request->email,
            'password'       => $request->password,
            'role'           => 'user',                       // unit admins only create clinical staff
            'institution_id' => Auth::user()->institution_id, // inherit the admin's institution
        ], $this->profileFieldValues($request)));

        $this->storeProfileImage($request, $user);
        $this->syncScoped($user, $request);

        return redirect()->route('unit-admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        $this->authorizeTarget($user);

        $units       = $this->managedUnits();
        $views       = $this->managedViews($units->pluck('id'));
        $userUnitIds = $user->units->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $userViewIds = $user->views->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        return view('unit-admin.users.edit', compact('user', 'units', 'views', 'userUnitIds', 'userViewIds'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeTarget($user);

        $request->validate(array_merge([
            'name'  => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$user->id}",
        ], $this->profileFieldRules()));

        $data = array_merge(
            ['name' => $request->name, 'email' => $request->email],
            $this->profileFieldValues($request)
        );

        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = $request->password;
        }

        $user->update($data);
        $this->storeProfileImage($request, $user);
        $this->syncScoped($user, $request);

        return redirect()->route('unit-admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        $this->authorizeTarget($user);

        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    /**
     * Sync the user's units & views within my scope only — assignments in units
     * I don't manage are preserved, so I can't clobber another unit admin's work.
     */
    private function syncScoped(User $user, Request $request): void
    {
        $unitIds = $this->managedUnitIds();
        $viewIds = UnitView::whereIn('unit_id', $unitIds)->pluck('id');

        $wantUnits = collect($request->input('unit_ids', []))->map('intval')->intersect($unitIds);
        $wantViews = collect($request->input('view_ids', []))->map('intval')->intersect($viewIds);

        $keepUnits = $user->units->pluck('id')->reject(fn ($id) => $unitIds->contains($id));
        $keepViews = $user->views->pluck('id')->reject(fn ($id) => $viewIds->contains($id));

        $user->units()->sync($keepUnits->merge($wantUnits)->unique()->values()->all());
        $user->views()->sync($keepViews->merge($wantViews)->unique()->values()->all());
    }
}
