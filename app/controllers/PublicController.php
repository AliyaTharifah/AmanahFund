<?php
declare(strict_types=1);

class PublicController extends Controller
{
    public function index(): void
    {
        $programModel = new Program();
        $donationModel = new Donation();

        $activePrograms = $programModel->getAll(true);
        $stats = $donationModel->getFinancialStats();

        $this->view('public/home', [
            'pageTitle'      => 'AmanahFund — Pengelolaan Donasi Masjid Berbasis Privacy by Design',
            'activeNav'      => 'home',
            'activePrograms' => array_slice($activePrograms, 0, 3),
            'stats'          => $stats,
        ]);
    }

    public function programs(): void
    {
        $programModel = new Program();
        $programs = $programModel->getPublicList();

        $this->view('public/programs', [
            'pageTitle' => 'Program Donasi Masjid — AmanahFund',
            'activeNav' => 'programs',
            'programs'  => $programs,
        ]);
    }

    public function programDetail(string $id): void
    {
        $programId = (int) $id;
        $programModel = new Program();
        $program = $programModel->findById($programId);

        if (!$program || $program['status'] === 'inactive') {
            http_response_code(404);
            $pageTitle = 'Program Tidak Ditemukan';
            require APP_PATH . '/views/errors/404.php';
            return;
        }

        $this->view('public/program_detail', [
            'pageTitle' => $program['title'] . ' — AmanahFund',
            'activeNav' => 'programs',
            'program'   => $program,
        ]);
    }

    public function transparency(): void
    {
        $donationModel = new Donation();
        $distModel = new FundDistribution();

        $stats = $donationModel->getFinancialStats();
        $programBreakdown = $donationModel->getProgramTransparencyBreakdown();
        $distributions = $distModel->getAll(50);

        $this->view('public/transparency', [
            'pageTitle'        => 'Transparansi Keuangan Masjid — AmanahFund',
            'activeNav'        => 'transparency',
            'stats'            => $stats,
            'programBreakdown' => $programBreakdown,
            'distributions'    => $distributions,
        ]);
    }

    public function ethics(): void
    {
        $this->view('public/ethics', [
            'pageTitle' => 'Etika Islam & Privasi Data — AmanahFund',
            'activeNav' => 'ethics',
        ]);
    }
}
