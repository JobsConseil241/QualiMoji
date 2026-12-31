<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Feedback;
use App\Models\Organization;
use App\Provisioning\ClientProvisioner;
use App\Provisioning\DemoDataGenerator;
use App\Provisioning\Templates\ClientTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function __construct(private DemoDataGenerator $demo) {}

    public function index()
    {
        return response()->json([
            'clients' => Organization::withCount(['branches', 'users'])->orderBy('name')->get()->map(fn ($org) => $this->summary($org)),
            'templates' => collect(ClientTemplate::all())->map(fn (ClientTemplate $t, string $key) => [
                'key' => $key,
                'label' => $t->label(),
                'description' => $t->description(),
                'branch_labels' => $t->branchLabels(),
            ])->values(),
        ]);
    }

    public function store(Request $request, ClientProvisioner $provisioner)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: (string) $request->input('name'))]);
        $validated = $request->validate([
            ...$this->identityRules(),
            'template' => ['required', Rule::in(array_keys(ClientTemplate::all()))],
            'with_demo' => 'boolean',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'logo' => 'nullable|mimes:jpg,jpeg,png,webp|max:2048',
        ], $this->messages());

        if ($request->hasFile('logo')) {
            $validated['logo_url'] = $this->storeLogo($request);
        }
        unset($validated['logo']);

        $created = $provisioner->create($validated);
        $this->audit($request, $created['organization'], 'client.created');

        return response()->json([
            'client' => $this->detail($created['organization']),
            'admin' => ['email' => $created['admin']->email, 'password' => $created['password']],
        ], 201);
    }

    public function show(Organization $organization)
    {
        return response()->json(['client' => $this->detail($organization)]);
    }

    public function update(Request $request, Organization $organization)
    {
        if ($request->has('slug')) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }
        $rules = array_map(fn ($rule) => ['sometimes', ...(array) $rule], $this->identityRules($organization));
        $rules['show_on_landing'] = ['sometimes', 'boolean'];
        $validated = $request->validate($rules, $this->messages());

        $organization->update($validated);
        $this->audit($request, $organization, 'client.updated', $validated);

        return response()->json(['client' => $this->detail($organization)]);
    }

    public function uploadLogo(Request $request, Organization $organization)
    {
        $request->validate(['logo' => 'required|mimes:jpg,jpeg,png,webp|max:2048']);
        $organization->update(['logo_url' => $this->storeLogo($request)]);
        $this->audit($request, $organization, 'client.logo_updated');

        return response()->json(['client' => $this->detail($organization)]);
    }

    public function suspend(Request $request, Organization $organization)
    {
        return $this->setActive($request, $organization, false);
    }

    public function activate(Request $request, Organization $organization)
    {
        return $this->setActive($request, $organization, true);
    }

    public function refreshDemo(Request $request, Organization $organization)
    {
        $this->demo->refresh($organization);
        $this->audit($request, $organization, 'client.demo_refreshed');

        return response()->json(['client' => $this->detail($organization)]);
    }

    public function clearDemo(Request $request, Organization $organization)
    {
        $this->demo->clear($organization);
        $this->audit($request, $organization, 'client.demo_cleared');

        return response()->json(['client' => $this->detail($organization)]);
    }

    private function identityRules(?Organization $current = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:60', Rule::notIn(Organization::RESERVED_SLUGS), Rule::unique('organizations', 'slug')->ignore($current?->id)],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'branch_label_singular' => ['required', 'string', 'max:40'],
            'branch_label_plural' => ['required', 'string', 'max:40'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'slug.required' => "L'identifiant est obligatoire.",
            'slug.unique' => 'Cet identifiant est déjà utilisé par un autre client.',
            'slug.not_in' => "Cet identifiant est réservé par l'application.",
            'primary_color.regex' => 'La couleur doit être au format #RRVVBB.',
            'admin_email.unique' => 'Un compte existe déjà avec cet e-mail.',
            'admin_email.email' => "L'e-mail de l'administrateur n'est pas valide.",
            'logo.image' => 'Le logo doit être une image.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ];
    }

    private function storeLogo(Request $request): string
    {
        return '/storage/' . Storage::disk('public')->putFile('logos', $request->file('logo'));
    }

    private function setActive(Request $request, Organization $organization, bool $active)
    {
        $organization->update(['is_active' => $active]);
        $this->audit($request, $organization, $active ? 'client.activated' : 'client.suspended');

        return response()->json(['client' => $this->detail($organization)]);
    }

    private function summary(Organization $org): array
    {
        $feedbacks = Feedback::whereIn('branch_id', Branch::where('organization_id', $org->id)->select('id'));

        return [
            ...$org->only(['id', 'name', 'slug', 'is_active', 'show_on_landing', 'logo_url', 'primary_color', 'template', 'branch_label_singular', 'branch_label_plural', 'branches_count', 'users_count']),
            'feedbacks_count' => (clone $feedbacks)->count(),
            'last_feedback_at' => (clone $feedbacks)->max('created_at'),
        ];
    }

    private function detail(Organization $org): array
    {
        $org = $org->fresh()->loadCount(['branches', 'users']);

        return [
            ...$this->summary($org),
            'last_demo_feedback_at' => $this->demo->lastFeedbackAt($org),
            'branches' => $org->branches()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'city']),
            'admins' => $org->users()->whereHas('userRole', fn ($q) => $q->where('role', 'admin'))->get(['id', 'name', 'email', 'last_sign_in_at']),
        ];
    }

    private function audit(Request $request, Organization $organization, string $action, array $details = []): void
    {
        AuditLog::create([
            'organization_id' => $organization->id,
            'actor_id' => $request->user()->id,
            'actor_email' => $request->user()->email,
            'action' => $action,
            'target_type' => 'organization',
            'target_id' => $organization->id,
            'details' => ['name' => $organization->name, ...$details],
        ]);
    }
}
