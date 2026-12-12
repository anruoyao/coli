<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Api\User\Notification;

use App\Support\Num;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Http\Resources\User\Notification\NotificationCollection;

class NotificationController extends Controller
{
    use SupportsApiResponses;

    public function getAll(Request $request)
    {
        return $this->listing(me()->notifications()->all()->get());
    }

    public function getMentions(Request $request)
    {
        return $this->listing(me()->notifications()->mentionable()->get());
    }

    public function getImportant(Request $request)
    {
        return $this->listing(me()->notifications()->important()->get());
    }

    private function listing($notifications)
    {
        return $this->responseSuccess(['data' => NotificationCollection::make($notifications)]);
    }

    public function markRead(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:300'],
            'ids.*' => ['required', 'uuid'],
        ]);

        me()->unreadNotifications()->whereIn('id', $data['ids'])->update(['read_at' => now()]);

        return $this->getUnreadCount();
    }

    public function markAllRead()
    {
        me()->unreadNotifications()->update(['read_at' => now()]);

        return $this->getUnreadCount();
    }

    public function getUnreadCount()
    {
        $unreadCount = me()->getUnreadNotificationsCount();

        return $this->responseSuccess([
            'data' => [
                'formatted' => Num::abbreviate($unreadCount),
                'raw' => $unreadCount
            ]
        ]);
    }

    public function deleteNotification(Request $request)
    {   
        $notificationId = $request->string('notification_id', null);

        if($notificationId->isUuid()) {
            $notificationData = me()->notifications()->where([
                'id' => $notificationId
            ])->first();

            if($notificationData) {
                $notificationData->delete();
            }
        }

        return $this->responseSuccess([
            'data' => null
        ]);
    }
}