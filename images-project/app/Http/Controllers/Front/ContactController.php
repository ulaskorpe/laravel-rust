<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Traits\HttpResponses;

class ContactController extends Controller
{
    use HttpResponses;

    public function contact()
    {
        return view('front.contact_page');
    }

    public function contact_post(Request $request)
    {
        //appsyslog('contact_post','',$request->all(),true);
        try {
            $request->validate([
                'name_surname' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'message' => 'required|string',
                'template_id' => 'nullable|exists:posts,id',
            ]);

            $contact = Contact::create([
                'name_surname' => $request->name_surname,
                'email' => $request->email,
                'phone' => $request->phone ?? null,
                'message' => $request->message, // Domain name zaten mesajın içinde
                'template_id' => $request->template_id ?? 0,
                'is_read' => 0,
            ]);

            return $this->success([''], __('front.message_sent_successfully'), 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error([''], $e->getMessage(), 422);
        } catch (\Exception $e) {
            return $this->error([''], $e->getMessage(), 500);
        }
    }

    public function newsletter_post(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
            ]);
$check = Newsletter::where('email', $request->email)->first();
if(empty($check)){
   
         $newsletter = Newsletter::create([
                'name' => $request->name,
                'email' => $request->email,
                'ip' => $request->ip(),
            ]);
        }
   
            return $this->success([''], __('front.newsletter_subscribed_successfully'), 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error([''], $e->getMessage(), 422);
        } catch (\Exception $e) {
            return $this->error([''], $e->getMessage(), 500);
        }
    }
}
