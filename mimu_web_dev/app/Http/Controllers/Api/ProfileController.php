<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudentAccessService;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    private function profileData(
        User $user,
        StudentAccessService $access
    ): array {

        return [

            'id' => $user->id,

            'name' => $user->name,

            'last_name' => $user->last_name,

            'full_name' => trim(
                $user->name . ' ' .
                $user->last_name
            ),

            'email' => $user->email,

            'phone' => $user->phone,

            'preferred_language' =>
                $user->preferred_language,

            'role' => 'PARENT_GUARDIAN',

            'role_label' => 'Padre o tutor',

            'students' => $access->students($user),

        ];
    }

    public function show(
        Request $request,
        StudentAccessService $access
    ) {

        return response()->json([

            'success' => true,

            'profile' => $this->profileData(
                $request->user(),
                $access
            ),

        ]);
    }

    public function update(
        Request $request,
        StudentAccessService $access,
        AccountAccessService $accountAccess
    ) {

        $validated = $request->validate([

            'phone' => [
                'present',
                'nullable',
                'string',
                'max:25',
                'regex:/^[0-9+\s().-]+$/'
            ],

        ]);

        $userId = $request->user()->id;

        return DB::transaction(function () use (
            $userId,
            $validated,
            $access,
            $accountAccess
        ) {

            $user = User::query()

                ->where('id', $userId)

                ->lockForUpdate()

                ->first();

            abort_unless(
                $user
                && $accountAccess->canAccessAndroid($user),
                403,
                'Cuenta no autorizada.'
            );

            $phone = $validated['phone'] ?? null;

            if ($phone !== null) {

                $phone = trim($phone);

                $phone = $phone !== ''
                    ? $phone
                    : null;
            }

            $user->phone = $phone;

            $user->save();

            return response()->json([

                'success' => true,

                'message' =>
                    'Perfil actualizado correctamente.',

                'profile' => $this->profileData(
                    $user,
                    $access
                ),

            ]);
        });
    }
}
