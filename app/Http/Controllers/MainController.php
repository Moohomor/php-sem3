<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MainController extends Controller
{
    public function index()
    {
        $data = json_decode(file_get_contents(storage_path('app/data.json')), true);
        $items = $data['items'];
        return view('welcome', compact('items'));
    }

    public function gallery($id)
    {
        $data = json_decode(file_get_contents(storage_path('app/data.json')), true);
        $items = $data['items'];
        $item = null;
        foreach ($items as $i) {
            if ($i['id'] == $id) {
                $item = $i;
                break;
            }
        }
        if (!$item) {
            abort(404);
        }
        return view('gallery', compact('item'));
    }
}
