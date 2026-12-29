<?php
namespace App\Http\Controllers;

use App\Services\TicketClassifier;
use Illuminate\Http\Request;

class ClassifyController extends Controller
{
    public function __invoke(Request $request, TicketClassifier $classifier)
    {
        $data = $request->validate(['text' => 'required|string|min:8|max:2200']);

        return response()->json(['suggestion' => $classifier->suggest($data['text'])]);
    }
}
