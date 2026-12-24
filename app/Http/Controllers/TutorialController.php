<?php

namespace App\Http\Controllers;

use App\Actions\Tutorial\GenerateTutorialChapterPdfAction;
use App\Http\Services\FileDownloadRecorder;
use App\Http\Services\TutorialService;
use App\Support\TraceId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function __construct(private TutorialService $tutorials) {}

    public function index(): RedirectResponse|View
    {
        $first = $this->tutorials->chapters()->first();

        if ($first === null) {
            return view('tutorial.show', ['chapters' => collect(), 'chapter' => null]);
        }

        return redirect()->route('tutorial.show', ['slug' => $first['slug']]);
    }

    /** Menampilkan satu bab tutorial berdasarkan slug, atau 404 kalau tidak ada. */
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

    /**
     * PDF tutorial bukan dokumen privat (isinya panduan umum), jadi pencatatan unduhannya
     * best-effort (BR-ACT-03), bukan mode wajib §25 D-04.
     */
    public function pdf(Request $request, string $slug, GenerateTutorialChapterPdfAction $generatePdf, FileDownloadRecorder $downloads): Response
    {
        $traceId = TraceId::current();
        $chapter = $this->tutorials->find($slug) ?? abort(404);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'PDF => '.$traceId.' => downloadChapterPdf : '.$slug,
            ['trace_id' => $traceId, 'user_id' => auth()->id(), 'slug' => $slug]
        );

        $downloads->record($request, 'tutorial_pdf');

        return response($generatePdf->execute($chapter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tutorial-'.$chapter['slug'].'.pdf"',
        ]);
    }
}
