<?php

namespace App\Http\Controllers;

use App\Actions\Tutorial\GenerateTutorialChapterPdfAction;
use App\Http\Services\TutorialService;
use App\Support\TraceId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Halaman tutorial penggunaan aplikasi (mode baca, tanpa layout admin), dibuka dari ikon
 * di navbar. Bukan menu sidebar, jadi diletakkan langsung di app/Http/Controllers/
 * (sama seperti LocaleController).
 */
class TutorialController extends Controller
{
    /**
     * Header log: nama class pemicu, dipakai di setiap entry log.
     *
     * @var string
     */
    protected $headerLog = '[TutorialController] => ';

    /**
     * Channel log yang dipakai controller ini.
     *
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private TutorialService $tutorials)
    {
    }

    public function index(): RedirectResponse|View
    {
        $first = $this->tutorials->chapters()->first();

        if ($first === null) {
            return view('tutorial.show', ['chapters' => collect(), 'chapter' => null]);
        }

        return redirect()->route('tutorial.show', ['slug' => $first['slug']]);
    }

    public function show(string $slug): View
    {
        $traceId = TraceId::current();
        $chapter = $this->tutorials->find($slug) ?? abort(404);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SHOW => '.$traceId.' => readChapter : '.$slug,
            ['trace_id' => $traceId, 'user_id' => auth()->id(), 'slug' => $slug]
        );

        return view('tutorial.show', [
            'chapters' => $this->tutorials->chapters(),
            'chapter' => $chapter,
        ]);
    }

    public function pdf(string $slug, GenerateTutorialChapterPdfAction $generatePdf): Response
    {
        $traceId = TraceId::current();
        $chapter = $this->tutorials->find($slug) ?? abort(404);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'PDF => '.$traceId.' => downloadChapterPdf : '.$slug,
            ['trace_id' => $traceId, 'user_id' => auth()->id(), 'slug' => $slug]
        );

        return response($generatePdf->execute($chapter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tutorial-'.$chapter['slug'].'.pdf"',
        ]);
    }
}
