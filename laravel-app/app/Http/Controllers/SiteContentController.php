<?php

namespace App\Http\Controllers;

use App\Event;
use App\GalleryItem;
use App\SiteSetting;
use App\Support\GalleryEmbed;
use App\Support\GalleryImage;
use App\Support\SiteContent;
use App\Support\SiteMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SiteContentController extends Controller
{
    /** Restrict Site Content management to Admin / Owner roles. */
    protected function authorizeAdmin()
    {
        if (! Auth::check() || (! Auth::user()->hasFullAdminAccess() && (int) Auth::user()->role_id !== 2)) {
            abort(403, 'You are not allowed to manage site content.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $tab = $request->get('tab', 'landing-menu');

        $data = [
            'tab'          => $tab,
            'landing'      => SiteMenu::landingItems(),
            'side'         => SiteMenu::sideItems(),
            'settings'     => SiteMenu::settingsItems(),
            'people'       => SiteMenu::peopleItems(),
            'landingOrder' => SiteMenu::landingOrder(),
            'sideOrder'    => SiteMenu::sideOrder(),
            'settingsOrder' => SiteMenu::settingsOrder(),
            'peopleOrder'  => SiteMenu::peopleOrder(),
            'schema'       => SiteContent::orderedSchema(),
            'pageSchema'   => SiteContent::pageSchema($tab),
            'galleryItems' => $tab === 'gallery' ? GalleryItem::where('board', 'gallery')->with('event')->ordered()->get() : collect(),
            'galleryTypes' => GalleryEmbed::types(),
            'events' => $tab === 'gallery' ? $this->galleryEvents() : collect(),
        ];

        return view('site_content.index', $data);
    }

    public function gallery()
    {
        $this->authorizeAdmin();

        return view('gallery.admin', [
            'galleryItems' => GalleryItem::where('board', 'gallery')->with('event')->ordered()->get(),
            'galleryTypes' => GalleryEmbed::types(),
            'pageSchema' => SiteContent::pageSchema('gallery'),
            'events' => $this->galleryEvents(),
        ]);
    }

    protected function galleryEvents()
    {
        return Event::query()
            ->where(function ($query) {
                $query->whereNull('internal_status')->orWhere('internal_status', '!=', 'cancelled');
            })
            ->orderByDesc('event_start_at')
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'event_start_at']);
    }

    public function saveLandingMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'landing_menu_order', SiteMenu::landingItems());

        return redirect('/admin/site-content?tab=landing-menu')->with('message', 'Landing menu order saved.');
    }

    public function saveSideMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'side_menu_order', SiteMenu::sideItems());

        return redirect('/admin/site-content?tab=side-menu')->with('message', 'Side menu order saved.');
    }

    public function saveSettingsMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'settings_menu_order', SiteMenu::settingsItems());

        return redirect('/admin/site-content?tab=settings-menu')->with('message', 'Settings menu order saved.');
    }

    public function savePeopleMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'people_menu_order', SiteMenu::peopleItems());

        return redirect('/admin/site-content?tab=people-menu')->with('message', 'People menu order saved.');
    }

    public function saveProductMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'product_menu_order', SiteMenu::productItems());

        return redirect('/admin/site-content?tab=product-menu')->with('message', 'Products menu order saved.');
    }

    public function saveWhatsappMenu(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'whatsapp_menu_order', SiteMenu::whatsappItems());

        return redirect('/admin/site-content?tab=whatsapp-menu')->with('message', 'WhatsApp Hub menu order saved.');
    }

    public function saveContentTabs(Request $request)
    {
        $this->authorizeAdmin();
        $this->saveOrder($request, 'content_tabs_order', SiteContent::contentTabItems());

        return redirect('/admin/site-content?tab=content-tabs')->with('message', 'Content tab order saved.');
    }

    public function saveContent(Request $request, $page)
    {
        $this->authorizeAdmin();

        $pageSchema = SiteContent::pageSchema($page);
        if (! $pageSchema) {
            abort(404);
        }

        $content = (array) $request->input('content', []);

        foreach ($pageSchema['fields'] as $key => [$type, $label, $default]) {
            if ($type === 'image') {
                $file = $request->file('image.' . $key);
                if ($file && $file->isValid()) {
                    $dir = public_path('images/site');
                    if (! is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                    $name = 'site_' . $page . '_' . $key . '_' . time() . '.' . $ext;
                    $file->move($dir, $name);
                    SiteContent::put($page . '.' . $key, 'images/site/' . $name);
                }
                // no file uploaded -> keep existing value
                continue;
            }

            if (array_key_exists($key, $content)) {
                SiteContent::put($page . '.' . $key, $content[$key]);
            }
        }

        return $this->galleryRedirect(ucfirst($page).' content saved.', '/admin/site-content?tab='.$page);
    }

    public function storeGalleryItem(Request $request)
    {
        $this->authorizeAdmin();

        $types = array_keys(GalleryEmbed::types());
        $request->validate([
            'type'        => 'required|in:' . implode(',', $types),
            'title'       => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'media_url'   => 'nullable|url|max:2048',
            'file'        => 'nullable|file|max:51200',
            'event_id'    => 'nullable|string|max:64',
            'event_label' => 'nullable|string|max:120',
        ]);

        $type = $request->input('type');
        $filePath = null;
        $thumbPath = null;

        if (in_array($type, GalleryEmbed::fileTypes(), true)) {
            $file = $request->file('file');
            if (! $file || ! $file->isValid()) {
                return back()->withErrors(['file' => 'Please upload a file for this media type.'])->withInput();
            }
            $stored = $this->storeGalleryFile($file, $type);
            if (! is_array($stored) || empty($stored['file'])) {
                return back()->withErrors(['file' => 'That file type is not allowed.'])->withInput();
            }
            $filePath = $stored['file'];
            $thumbPath = $stored['thumb'];
        } elseif (in_array($type, GalleryEmbed::urlTypes(), true)) {
            if (! $request->filled('media_url')) {
                return back()->withErrors(['media_url' => 'Please paste a link for this media type.'])->withInput();
            }
        }

        $maxSort = (int) GalleryItem::max('sort_order');

        GalleryItem::create(array_merge([
            'type'        => $type,
            'board'       => 'gallery',
            'title'       => $request->input('title'),
            'description' => $request->input('description'),
            'file_path'   => $filePath,
            'thumb_path'  => $thumbPath,
            'media_url'   => $request->input('media_url'),
            'sort_order'  => $maxSort + 1,
            'is_published'=> true,
        ], $this->galleryEventInput($request)));

        return $this->galleryRedirect('Gallery item added.');
    }

    public function updateGalleryItem(Request $request, $id)
    {
        $this->authorizeAdmin();

        $item = GalleryItem::findOrFail($id);
        $types = array_keys(GalleryEmbed::types());

        $request->validate([
            'type'        => 'required|in:' . implode(',', $types),
            'title'       => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'media_url'   => 'nullable|url|max:2048',
            'file'        => 'nullable|file|max:51200',
            'event_id'    => 'nullable|string|max:64',
            'event_label' => 'nullable|string|max:120',
        ]);

        $type = $request->input('type');
        $filePath = $item->file_path;
        $thumbPath = $item->thumb_path;

        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $stored = $this->storeGalleryFile($request->file('file'), $type);
            if (! is_array($stored) || empty($stored['file'])) {
                return back()->withErrors(['file' => 'That file type is not allowed.'])->withInput();
            }
            $this->forgetStoredFile($filePath, $stored['file']);
            $this->forgetStoredFile($thumbPath, isset($stored['thumb']) ? $stored['thumb'] : null);
            $filePath = $stored['file'];
            $thumbPath = $stored['thumb'];
        } elseif (in_array($type, GalleryEmbed::urlTypes(), true)) {
            $this->forgetStoredFile($filePath);
            $this->forgetStoredFile($thumbPath);
            $filePath = null;
            $thumbPath = null;
        }

        $item->update(array_merge([
            'type'        => $type,
            'title'       => $request->input('title'),
            'description' => $request->input('description'),
            'file_path'   => $filePath,
            'thumb_path'  => $thumbPath,
            'media_url'   => $request->input('media_url'),
        ], $this->galleryEventInput($request)));

        return $this->galleryRedirect('Gallery item updated.');
    }

    public function deleteGalleryItem($id)
    {
        $this->authorizeAdmin();
        $item = GalleryItem::findOrFail($id);
        GalleryImage::deleteStored($item->file_path);
        if ($item->thumb_path !== $item->file_path) {
            GalleryImage::deleteStored($item->thumb_path);
        }
        $item->delete();

        return $this->galleryRedirect('Gallery item removed.');
    }

    public function reorderGalleryItems(Request $request)
    {
        $this->authorizeAdmin();

        $order = array_map('intval', (array) $request->input('order', []));
        foreach ($order as $pos => $id) {
            GalleryItem::where('id', $id)->update(['sort_order' => $pos]);
        }

        return $this->galleryRedirect('Gallery order saved.');
    }

    private function galleryRedirect($message, $fallback = '/admin/gallery')
    {
        $return = (string) request()->input('return_to');
        $allowed = ['/admin/gallery', '/admin/site-content?tab=gallery'];
        if (! in_array($return, $allowed, true)) {
            $return = $fallback;
        }

        return redirect($return)->with('message', $message);
    }

    private function galleryEventInput(Request $request)
    {
        $eventId = trim((string) $request->input('event_id'));
        if ($eventId !== '' && ! Event::where('id', $eventId)->exists()) {
            $eventId = '';
        }
        $label = trim((string) $request->input('event_label'));

        return [
            'event_id' => $eventId !== '' ? $eventId : null,
            'event_label' => $label !== '' ? mb_substr($label, 0, 120) : null,
        ];
    }

    private function storeGalleryFile($file, $type)
    {
        $dir = public_path('images/gallery');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if ($type === 'image') {
            $pair = GalleryImage::storeUpload($file, $dir);
            if ($pair) {
                return $pair;
            }

            return null;
        }
        $allowed = [
            'video' => ['mp4', 'webm', 'mov'],
            'audio' => ['mp3', 'm4a', 'wav', 'ogg'],
        ];
        $original = strtolower((string) $file->getClientOriginalName());
        if (! isset($allowed[$type]) || strpos($original, '.php') !== false || strpos($original, '.phtml') !== false || strpos($original, '.phar') !== false) {
            return null;
        }
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, $allowed[$type], true)) {
            return null;
        }
        $name = 'gallery_'.$type.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
        $file->move($dir, $name);

        return ['file' => 'images/gallery/'.$name, 'thumb' => null];
    }

    private function forgetStoredFile($path, $keep = null)
    {
        if (! $path || $path === $keep) {
            return;
        }
        GalleryImage::deleteStored($path);
    }

    private function saveOrder(Request $request, $settingKey, array $items)
    {
        $order = (array) $request->input('order', []);
        $valid = array_keys($items);
        $order = array_values(array_filter($order, function ($k) use ($valid) {
            return in_array($k, $valid, true);
        }));
        SiteSetting::setValue($settingKey, $order);
    }
}
