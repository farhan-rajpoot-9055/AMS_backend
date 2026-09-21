<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invite\AcceptInviteFromRequest;
use App\Http\Requests\Invite\SendInviteFormRequest;
use App\Http\Requests\Invite\UpdateInviteFormRequest;
use App\Models\Invite;

use App\Services\CheckLimitService;
use App\Models\Organization\OrganizationUser;
use App\Services\Invite\InviteService;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InviteController extends Controller
{
    /**
     * @var InviteService
     */
    private $inviteService;
    private $checkLimitService;

    /**
     * InviteController constructor.
     */
    public function __construct()
    {
        $this->inviteService = new InviteService();
        $this->checkLimitService = new CheckLimitService();
    }

    /**
     * Fetch list of pending invites
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            return response()->json($this->inviteService->list($sortBy, $orderBy, $request->input('view')));
        }  catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Fetches data needed for invite create
     * @return \Illuminate\Http\JsonResponse
     */
    public function create()
    {

        try {
           $status = $this->checkUsersLimit('create');
            if($status['status']) {
                return response()->json([
                    'data' => $this->inviteService->getCreateData()
                ]);
            } else {
                return response()->json($status, 400);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }


    /**
     * Invite an user to join organization via mail
     *
     * @param SendInviteFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function inviteNewUser(SendInviteFormRequest $request)
    {
        $domain = explode("@",$request->input('email'));
        if(!checkdnsrr($domain[1],"MX")) {
            return response()->json(['message' => 'Email Address Invalid.'], 400);
        }

        try {
            return response()->json([
                'message' => "Your invitation has been sent.",
                'data' => $this->inviteService->inviteNewUser($request->all())
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }

    /**
     * send another invite to the invitee
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function inviteAgain($id)
    {
        try {
            $this->inviteService->inviteAgain((int) $id);
            return response()->json([
                'message' => "Your invitation has been sent."
            ]);
        }  catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTrace()
                ], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        }
    }

    /**
     * Get data needed for invite edit
     *
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->inviteService->getEditData((int)$id));
        }  catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Update an invite info
     *
     * @param UpdateInviteFormRequest $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateInviteFormRequest $request, $id)
    {
        try {
            $this->inviteService->update($request->all(), (int) $id);
            return response()->json(["message" => "Invite edited successfully"]);
        }  catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Deletes an invite
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->inviteService->destroy((int) $id);
            return response()->json(["message" => "Invitation cancelled successfully"]);
        }  catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Verifies invite token and checks if invitee is already a member of the organization
     *
     * @param AcceptInviteFromRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function acceptInvite(AcceptInviteFromRequest $request)
    {
        try {
            return response()->json($this->inviteService->acceptInvite($request->token));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }


    public function checkUsersLimit ($type)
    {
        $status = $this->checkLimitService->checkLimit('organization_user', $type);
        return $status;
    }
}
