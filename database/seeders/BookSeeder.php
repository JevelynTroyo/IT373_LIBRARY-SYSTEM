<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['title' => 'Noli Me Tangere', 'author' => 'Jose Rizal', 'year' => 1887, 'category' => 'Filipiniana'],
            ['title' => 'Florante at Laura', 'author' => 'Francisco Balagtas', 'year' => 1838, 'category' => 'Filipiniana'],
            [
                'title' => 'My Fake Boyfriend Is a Billionaire',
                'author' => 'Mikaela Santos',
                'year' => 2021,
                'category' => 'Romance',
                'description' => "Mikaela is tired of her ex spreading rumors that she's still hung up on him, especially with her cousin's wedding coming up and the entire family watching. In a moment of panic, she hires a stranger from a talent agency to play her boyfriend for three days. What she doesn't know is that \"Ethan\" is really Ethan Villaraza, the youngest billionaire in the country, who is hiding from his family's plan to marry him off for a business merger. As they fake their way through dinners, dance floors, and awkward family interrogations, the act becomes harder to tell apart from the truth. When Ethan's real identity is exposed in front of everyone, Mikaela must decide whether the man she fell for was ever fake at all.",
            ],
            [
                'title' => "The Bad Boy's Secret Contract",
                'author' => 'Jessa Villanueva',
                'year' => 2019,
                'category' => 'Teen Fiction',
                'description' => "Lia is a scholarship student who needs money fast to pay for her mother's medical treatment. Her only offer comes from Dane, the school's most notorious troublemaker, who wants a tutor to help him pass his exams. The contract has strict rules: meet in secret, never speak to him in public, and tell no one, especially his gang. As the sessions continue, Lia notices that Dane isn't dumb at all. He's deliberately failing to stay away from the family business his father wants him to inherit. Their late-night study sessions turn into honest conversations, and the rules begin to crumble. When the contract is discovered, both must choose between their reputations and the one person who sees who they really are.",
            ],
            [
                'title' => "Dating My Brother's Best Friend",
                'author' => 'Camille Reyes',
                'year' => 2022,
                'category' => 'Romance',
                'description' => "Nina has had a crush on Marco since she was twelve, but he always treated her like a kid sister. Years later, Marco moves back to town and becomes her older brother's roommate, and suddenly he's everywhere: at breakfast, at family dinners, in her dreams. After a New Year's party ends in an unplanned kiss, they agree it was a mistake. Then they keep making it. Sneaking around the house, hiding behind excuses, and lying to the brother they both love becomes exhausting. When the secret finally comes out, the friendship Marco values most is on the line, and Nina has to find out whether she's just a crush from the past or the future he actually wants.",
            ],
            [
                'title' => 'The Last Dragon Heir',
                'author' => 'Aria Montenegro',
                'year' => 2020,
                'category' => 'Fantasy',
                'description' => "Kael is a stable boy in the crumbling kingdom of Verenthal, where dragons are said to have died out centuries ago. When a dying dragon egg hatches in his barn and bonds to him, he learns he is the last descendant of the ancient dragon riders. The royal family, who rule by hiding that truth, sends hunters after him. Kael flees across the Ashen Mountains with a sarcastic runaway princess and a cranky old knight, searching for the legendary Dragon Court. With every mile, he discovers that the kingdom's history was rewritten to erase his bloodline, and that the crown he's running from may belong to him.",
            ],
            [
                'title' => 'Whispers in Room 13',
                'author' => 'Nathan Cruz',
                'year' => 2018,
                'category' => 'Horror',
                'description' => "Saint Aurelio's dormitory has no Room 13. The numbers jump from 12 to 14, and nobody will explain why. Four college students, bored and curious, break into the sealed room on a dare. Inside they find a bare mattress, a cracked mirror, and a faint whispering that seems to know their names, their fears, and the secrets they've never told. Over the following nights the whispers grow louder, and the students begin to disappear one by one. The survivors dig through old records and learn that the room only stays quiet when someone takes a permanent place inside it. The last student realizes the dorm has been choosing its next resident from the start.",
            ],
            [
                'title' => 'She Disappeared at Midnight',
                'author' => 'Lyra Fernandez',
                'year' => 2023,
                'category' => 'Mystery',
                'description' => "Journalist Elena returns to her small hometown for the funeral of her best friend Marisol, whose death the police have ruled an accident. Something doesn't fit. Marisol was afraid of the river where she supposedly fell, and she had sent Elena a cryptic message the night before. While searching Marisol's old room, Elena finds a folder of faded missing-person flyers from ten years ago, each belonging to a girl who vanished at midnight. The townspeople grow cold and defensive as she asks questions. Piece by piece, Elena uncovers a long-buried pattern and realizes that the person silencing the truth is someone she has trusted all her life.",
            ],
            [
                'title' => 'Transfer Student from Another Galaxy',
                'author' => 'Kai Mendoza',
                'year' => 2021,
                'category' => 'Sci-Fi',
                'description' => "Zia is an ordinary high school student whose biggest worry is her chemistry grade, until the quiet new transfer student, Orin, starts glitching in gym class and accidentally bends a basketball hoop with his bare hands. Zia confronts him and learns he is a runaway alien prince, hiding on Earth to avoid being dragged into an interstellar war. She agrees to help him blend in, teaching him slang, school rules, and why humans love pizza. But their secret is threatened when a new substitute teacher arrives, who is actually a bounty hunter hired to bring Orin home. Zia has to protect her new friend while deciding whether she's ready to leave Earth with him.",
            ],
            [
                'title' => 'The Mafia King\'s Innocent Wife',
                'author' => 'Bianca Delgado',
                'year' => 2020,
                'category' => 'Action',
                'description' => "To save her family from ruin, Sofia agrees to marry Dominic Ferrara, the feared head of the city's most powerful crime family. She expects a cruel husband and a cold house, but she finds a man who barely sleeps and trusts no one, haunted by the betrayal that killed his brother. Living inside his guarded mansion, Sofia slowly learns the family's secrets and the rules of the underworld. When a rival family kidnaps her to get to Dominic, she discovers a strength she didn't know she had. Now she must choose between running to freedom and standing beside the husband who never wanted a wife but may have found a partner.",
            ],
            [
                'title' => 'Accidentally Married to the CEO',
                'author' => 'Stephanie Lim',
                'year' => 2022,
                'category' => 'Romance',
                'description' => "Chloe is an overworked assistant who goes on a business trip to Las Vegas and wakes up with a pounding headache, a ring on her finger, and a marriage certificate signed by her boss, the icy CEO Adrian Cole. Neither remembers a thing. They agree to keep it quiet and file for an annulment as soon as they return home. But the paperwork keeps getting delayed, office rumors begin to spread, and Chloe starts seeing a softer side of Adrian that nobody else knows. Between forced dinners with his family and a rival who wants to expose them, the fake solution slowly turns into something they're both afraid to name.",
            ],
            [
                'title' => 'The Girl Who Saw Ghosts',
                'author' => 'Marco Dela Cruz',
                'year' => 2017,
                'category' => 'Paranormal',
                'description' => "Ever since a near-drowning at age seven, ten-year-old Mira has been able to see the dead. Her parents think she has an overactive imagination, and her classmates avoid her. One night a ghost boy appears at her window, begging her to find his missing body so he can rest. His clues lead Mira to an abandoned orphanage at the edge of town. Inside, she uncovers old records, hidden rooms, and a photograph that includes her own grandmother. The deeper she goes, the more she realizes that her family is tied to what happened there, and that the dead aren't the only ones keeping secrets.",
            ],
            [
                'title' => 'Queen of the Cursed Kingdom',
                'author' => 'Selene Navarro',
                'year' => 2024,
                'category' => 'Fantasy',
                'description' => "Every ruler of Eldrath has turned to stone on their twenty-fifth birthday, and Princess Alira is now one year away from hers. Crowned early after her father's death, she keeps the curse hidden from her people while searching ancient libraries for a cure. Her only lead is a charming rogue sorcerer named Riven, who has his own reasons for wanting the royal line to fall. Together they travel through enchanted forests and forgotten temples, uncovering the origin of the curse. When the truth is revealed, Alira learns that breaking it will require a sacrifice, and she must decide what a queen is willing to lose to save her kingdom.",
            ],
            [
                'title' => 'Love Letters from 2050',
                'author' => 'Ivy Bautista',
                'year' => 2023,
                'category' => 'Sci-Fi',
                'description' => "While cleaning her grandmother's attic, seventeen-year-old Jade finds an old brass mailbox that shouldn't work. The next morning it holds a handwritten letter signed by someone who claims to be her future husband, writing from the year 2050. At first she assumes it's a prank, but the letters mention private details no one could know. Then they begin to warn her about a disaster coming in three years. Jade writes back, and a strange friendship forms across time. But every change she makes alters the letters she receives, and she must decide whether to trust him, prevent the tragedy, or risk erasing the love story entirely.",
            ],
            [
                'title' => 'Campus Heartthrob vs. Campus Nerd',
                'author' => 'Trisha Ramos',
                'year' => 2019,
                'category' => 'Teen Fiction',
                'description' => "Gabby, the class president and top student, has been in a rivalry with Leo, the varsity basketball captain, since freshman year. They compete over grades, student council votes, and even who gets the best seat in the cafeteria. When their teacher pairs them for a semester-long science project, they're forced to work together. Late-night study sessions, shared snacks, and reluctant teamwork slowly replace the bickering. Just as they begin to admit their feelings, a leaked group chat full of unkind messages threatens to ruin both their reputations. They have to figure out who's behind it and whether their new bond is strong enough to survive the whole school watching.",
            ],
            [
                'title' => 'The Silent Witness',
                'author' => 'Daniel Ocampo',
                'year' => 2021,
                'category' => 'Thriller',
                'description' => "Theo is a teenager with selective mutism who speaks only to his younger sister. One night, from his bedroom window, he sees a man bury something in the neighbor's backyard. The next day, police announce that a woman has gone missing. When Theo tries to tell his parents, nobody understands his scribbled notes, and the killer realizes someone saw him. Strange messages begin appearing in the neighborhood, each one closer to Theo's home. With the police dismissing him and time running out, Theo has to find a way to communicate the truth without a single spoken word, before the killer silences him for good.",
            ],
            [
                'title' => "Reborn as the Villain's Daughter",
                'author' => 'Hana Aquino',
                'year' => 2024,
                'category' => 'Fantasy',
                'description' => "A tired office worker falls asleep reading her favorite novel and wakes up as an infant in a lavish nursery. She quickly realizes she's been reborn as the daughter of Duke Valtieri, the cold villain who, in the story, is executed along with his entire family. Knowing exactly how it ends, she decides to rewrite the plot by charming her father, protecting her older brothers, and staying far away from the heroine. But the story has a will of its own. Prophecies appear, new characters arrive who weren't in the book, and the line between the plot she remembers and the future she's building starts to blur.",
            ],
            [
                'title' => 'Summer in Siargao',
                'author' => 'Pia Gonzales',
                'year' => 2022,
                'category' => 'Slice of Life',
                'description' => "Rina has spent six years in a corporate job in Manila and has forgotten what it feels like to rest. After a breakdown in the middle of a meeting, she takes a three-month leave and flies to Siargao with no plan. Needing money and something to do, she ends up working at a small surf cafe by the beach. Between early-morning waves, island festivals, and long conversations with Kuya Dado, a local surf instructor who becomes her closest friend, she starts noticing the things she's been missing: slow mornings, honest laughter, and a life without a schedule. When her leave ends, she must decide whether to return to the city or build something new.",
            ],
            [
                'title' => 'The Vampire Next Door',
                'author' => 'Elise Navarro',
                'year' => 2016,
                'category' => 'Paranormal',
                'description' => "Sixteen-year-old Cassie is suspicious of her new neighbors. They never open their curtains, never go out in daylight, and the handsome boy, Julian, skipped the entire block party buffet. One night she sneaks into their yard and discovers the truth: Julian is a centuries-old vampire trying to live a quiet, ordinary life under a false name. Instead of fleeing, Cassie becomes fascinated and slowly earns his trust. As they grow closer, Julian shares stories from centuries past and the loneliness that has followed him. But a vampire hunter has arrived in town, disguised as a friendly new teacher, and Cassie must choose which side she's on.",
            ],
            [
                'title' => 'Rules of Falling in Love',
                'author' => 'Anna Castillo',
                'year' => 2020,
                'category' => 'Romance',
                'description' => 'After a painful breakup, writer Cara writes a list of strict rules to protect her heart: no coffee dates, no poetry, no charming bookstore owners, and absolutely no falling in love before the next book deadline. Then she meets Theo, who runs the cozy bookstore next to her favorite cafe and has a talent for recommending exactly the book she needs. Each time they meet, another rule is broken, sometimes by accident and sometimes on purpose. As she writes her new novel, the story starts mirroring her own life. Cara has to decide whether to keep her rules, her heart safe, and her story unfinished, or to let someone in.',
            ],
            [
                'title' => 'The Haunted Library',
                'author' => 'Joshua Rivera',
                'year' => 2023,
                'category' => 'Horror',
                'description' => "Owen takes the night-shift job at an old city library because it's quiet and pays well. On his second week, he notices books in the archive room rearranging themselves overnight, their spines forming messages. When he reads one aloud, the doors lock, the lights flicker, and a cold voice answers from between the shelves. Searching the library's records, he learns that it was built on top of a forgotten graveyard and that the dead have been trying to tell their stories for decades. Every book holds one, and each requires a reader. Owen must finish every story before sunrise, or the library will keep him as its next one.",
            ],
            [
                'title' => "Don't Fall for the Mean Girl",
                'author' => 'Carla Domingo',
                'year' => 2021,
                'category' => 'Teen Fiction',
                'description' => "Everyone at Ridgemont High knows to stay out of Selene's way. She's rich, sharp-tongued, and rules the hallways like a queen. New student Maya just wants to keep her head down, but she's assigned as Selene's lab partner, and her plan to stay invisible falls apart. Over weeks of experiments and awkward silences, Maya notices cracks in the perfect image: skipped lunches, a phone that never rings, a family that never shows up. When Maya refuses to be scared off, Selene's walls slowly come down. But befriending the girl everyone hates comes at a cost, and Maya has to choose between her new circle of friends and the one person nobody else bothers to understand.",
            ],
        ];

        foreach ($books as $attributes) {
            $categoryName = $attributes['category'];
            unset($attributes['category']);

            $category = Category::where('name', $categoryName)->firstOrFail();
            $book = Book::updateOrCreate(
                ['title' => $attributes['title'], 'author' => $attributes['author']],
                [...$attributes, 'category_id' => $category->id],
            );

            $cover = $this->coverPathFor($book);
            if ($cover) {
                Storage::disk('public')->put($cover, $this->createCoverSvg($book));
                $book->update(['cover' => $cover]);
            }

            $book->copies()->update(['status' => 'available']);

            $missingCopies = 30 - $book->copies()->count();
            for ($copyNumber = 0; $copyNumber < $missingCopies; $copyNumber++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'barcode' => 'LIB'.Str::upper(Str::random(10)),
                    'status' => 'available',
                ]);
            }
        }
    }

    private function coverPathFor(Book $book): ?string
    {
        $stories = [
            'Noli Me Tangere',
            'Florante at Laura',
            'My Fake Boyfriend Is a Billionaire',
            "The Bad Boy's Secret Contract",
            "Dating My Brother's Best Friend",
            'The Last Dragon Heir',
            'Whispers in Room 13',
            'She Disappeared at Midnight',
            'Transfer Student from Another Galaxy',
            "The Mafia King's Innocent Wife",
            'Accidentally Married to the CEO',
            'The Girl Who Saw Ghosts',
            'Queen of the Cursed Kingdom',
            'Love Letters from 2050',
            'Campus Heartthrob vs. Campus Nerd',
            'The Silent Witness',
            "Reborn as the Villain's Daughter",
            'Summer in Siargao',
            'The Vampire Next Door',
            'Rules of Falling in Love',
            'The Haunted Library',
            "Don't Fall for the Mean Girl",
        ];

        if (! in_array($book->title, $stories, true)) {
            return null;
        }

        $slug = Str::slug($book->title);

        return 'covers/story-'.$slug.'.svg';
    }

    private function createCoverSvg(Book $book): string
    {
        $palette = match ($book->category?->name) {
            'Romance' => ['#4a1024', '#c84b78', '#fff7f8'],
            'Teen Fiction' => ['#1d1745', '#3e72ad', '#f8f5ff'],
            'Fantasy' => ['#19123d', '#6d5ac6', '#fff9ef'],
            'Horror' => ['#07090f', '#5b1d25', '#f7ecec'],
            'Mystery', 'Thriller' => ['#10182a', '#314c70', '#f5f1d5'],
            'Sci-Fi' => ['#071b32', '#176d86', '#eafcff'],
            'Action' => ['#32100e', '#9b3527', '#fff4df'],
            'Paranormal' => ['#16142e', '#65538f', '#f7f2ff'],
            'Slice of Life' => ['#174356', '#dc8f73', '#fff8e8'],
            'Filipiniana' => ['#5a2e1a', '#b8843a', '#fff9df'],
            default => ['#16263a', '#657d98', '#f8f4e8'],
        };

        [$dark, $accent, $light] = $palette;
        $titleLines = $this->wrapTitle($book->title, 19);
        $titleSvg = '';
        $fontSize = count($titleLines) >= 4 ? 44 : (count($titleLines) === 3 ? 48 : 56);
        $titleHeight = $fontSize * 1.08;
        $startY = 620 - (count($titleLines) - 1) * $titleHeight * 0.5;

        foreach ($titleLines as $index => $line) {
            $titleSvg .= '<text x="300" y="'.($startY + $index * $titleHeight).'" text-anchor="middle" fill="'.$light.'" font-family="Georgia, serif" font-size="'.$fontSize.'" font-weight="700" letter-spacing="1">'.e($line).'</text>';
        }

        $author = e($book->author);
        $category = e($book->category?->name ?? 'Story');
        $motif = $this->coverMotif($book->title, $accent);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900" viewBox="0 0 600 900">
  <defs>
    <linearGradient id="background" x1="0" y1="0" x2="0.85" y2="1">
      <stop offset="0" stop-color="{$dark}"/>
      <stop offset="0.72" stop-color="{$accent}"/>
      <stop offset="1" stop-color="{$dark}"/>
    </linearGradient>
    <radialGradient id="glow" cx="50%" cy="36%" r="52%">
      <stop offset="0" stop-color="{$light}" stop-opacity=".42"/>
      <stop offset=".65" stop-color="{$accent}" stop-opacity=".12"/>
      <stop offset="1" stop-color="{$dark}" stop-opacity="0"/>
    </radialGradient>
    <filter id="shadow" x="-30%" y="-30%" width="160%" height="160%">
      <feGaussianBlur in="SourceAlpha" stdDeviation="9"/>
      <feOffset dy="12"/>
      <feComponentTransfer><feFuncA type="linear" slope=".42"/></feComponentTransfer>
      <feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge>
    </filter>
    <pattern id="grain" width="32" height="32" patternUnits="userSpaceOnUse">
      <circle cx="4" cy="6" r="1" fill="{$light}" opacity=".08"/>
      <circle cx="19" cy="13" r=".8" fill="{$light}" opacity=".06"/>
      <circle cx="27" cy="25" r="1.2" fill="#000" opacity=".05"/>
    </pattern>
  </defs>
  <rect width="600" height="900" fill="url(#background)"/>
  <rect width="600" height="900" fill="url(#glow)"/>
  <rect width="600" height="900" fill="url(#grain)"/>
  <circle cx="510" cy="115" r="190" fill="{$light}" opacity=".055"/>
  <circle cx="70" cy="770" r="230" fill="#000" opacity=".09"/>
  <rect x="26" y="26" width="548" height="848" rx="8" fill="none" stroke="{$light}" stroke-width="2" opacity=".38"/>
  <rect x="44" y="44" width="512" height="812" rx="4" fill="none" stroke="{$light}" stroke-width="1" opacity=".16"/>

  <text x="300" y="96" text-anchor="middle" fill="{$light}" font-family="Arial, sans-serif" font-size="21" font-weight="700" letter-spacing="7">{$category}</text>
  <line x1="220" y1="118" x2="380" y2="118" stroke="{$light}" stroke-width="2" opacity=".72"/>

  <g filter="url(#shadow)">
    {$motif}
  </g>

  <rect x="68" y="520" width="464" height="205" rx="3" fill="#05070a" opacity=".28"/>
  <rect x="68" y="520" width="464" height="205" rx="3" fill="{$dark}" fill-opacity=".12" stroke="{$light}" stroke-width="1" stroke-opacity=".14"/>
  {$titleSvg}

  <line x1="190" y1="766" x2="410" y2="766" stroke="{$light}" stroke-width="2" opacity=".78"/>
  <text x="300" y="812" text-anchor="middle" fill="{$light}" font-family="Arial, sans-serif" font-size="28" font-weight="700" letter-spacing="3">{$author}</text>
  <text x="300" y="846" text-anchor="middle" fill="{$light}" font-family="Arial, sans-serif" font-size="17" letter-spacing="5">{$book->year}</text>
</svg>
SVG;
    }

    private function wrapTitle(string $title, int $maxLength): array
    {
        $words = explode(' ', $title);
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = trim($line.' '.$word);
            if (strlen($candidate) <= $maxLength) {
                $line = $candidate;
            } else {
                if ($line !== '') {
                    $lines[] = $line;
                }
                $line = $word;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return array_slice($lines, 0, 4);
    }

    private function coverMotif(string $title, string $accent): string
    {
        return match ($title) {
            'Noli Me Tangere' => '<circle cx="300" cy="290" r="140" fill="'.$accent.'" opacity=".22"/><path d="M220 420V240L300 185L380 240V420Z" fill="'.$accent.'" opacity=".7"/><path d="M300 185V420M220 240H380" stroke="#fff" stroke-width="10" opacity=".75"/>',
            'Florante at Laura' => '<path d="M300 175C230 225 205 315 300 430C395 315 370 225 300 175Z" fill="'.$accent.'" opacity=".75"/><path d="M235 350C270 330 330 330 365 350M265 290C285 275 315 275 335 290" fill="none" stroke="#fff" stroke-width="12" opacity=".8"/>',
            'My Fake Boyfriend Is a Billionaire' => '<circle cx="300" cy="330" r="118" fill="none" stroke="'.$accent.'" stroke-width="18"/><path d="M300 390 C250 340 205 300 205 250 C205 210 245 190 300 245 C355 190 395 210 395 250 C395 300 350 340 300 390Z" fill="'.$accent.'" opacity=".9"/>',
            'The Bad Boy\'s Secret Contract' => '<rect x="215" y="205" width="170" height="220" rx="12" fill="none" stroke="'.$accent.'" stroke-width="16"/><path d="M240 275H360M240 320H360M240 365H330" stroke="'.$accent.'" stroke-width="12"/>',
            "Dating My Brother's Best Friend" => '<circle cx="300" cy="285" r="110" fill="'.$accent.'" opacity=".45"/><path d="M300 390 C250 340 205 300 205 250 C205 210 245 190 300 245 C355 190 395 210 395 250 C395 300 350 340 300 390Z" fill="'.$accent.'" opacity=".9"/>',
            'The Last Dragon Heir' => '<path d="M300 180 C360 220 390 300 370 390 C350 470 250 470 230 390 C210 300 240 220 300 180Z" fill="'.$accent.'" opacity=".75"/><path d="M240 260L170 210L210 330M360 260L430 210L390 330" fill="'.$accent.'"/>',
            'Whispers in Room 13' => '<rect x="210" y="190" width="180" height="260" rx="12" fill="'.$accent.'" opacity=".65"/><text x="300" y="345" text-anchor="middle" fill="#fff" font-size="92" font-weight="700">13</text>',
            'She Disappeared at Midnight' => '<circle cx="300" cy="300" r="150" fill="'.$accent.'" opacity=".25"/><path d="M300 155A145 145 0 1 0 300 445A105 105 0 1 1 300 155Z" fill="'.$accent.'" opacity=".85"/>',
            'Transfer Student from Another Galaxy' => '<circle cx="300" cy="300" r="130" fill="none" stroke="'.$accent.'" stroke-width="14"/><circle cx="300" cy="300" r="35" fill="'.$accent.'"/><circle cx="420" cy="205" r="18" fill="'.$accent.'"/>',
            "The Mafia King's Innocent Wife" => '<path d="M210 430V235L300 165L390 235V430Z" fill="'.$accent.'" opacity=".6"/><path d="M300 165V430M210 235H390" stroke="#fff" stroke-width="10" opacity=".7"/>',
            'Accidentally Married to the CEO' => '<circle cx="300" cy="310" r="145" fill="'.$accent.'" opacity=".18"/><circle cx="300" cy="310" r="70" fill="none" stroke="'.$accent.'" stroke-width="18"/>',
            'The Girl Who Saw Ghosts' => '<path d="M300 180C220 180 175 250 195 430H405C425 250 380 180 300 180Z" fill="'.$accent.'" opacity=".75"/><circle cx="260" cy="300" r="18" fill="#fff"/><circle cx="340" cy="300" r="18" fill="#fff"/>',
            'Queen of the Cursed Kingdom' => '<path d="M205 390L225 230L275 300L300 210L325 300L375 230L395 390Z" fill="'.$accent.'" opacity=".85"/><circle cx="300" cy="420" r="24" fill="'.$accent.'"/>',
            'Love Letters from 2050' => '<rect x="195" y="220" width="210" height="170" rx="14" fill="'.$accent.'" opacity=".75"/><path d="M195 220L300 310L405 220" fill="none" stroke="#fff" stroke-width="12"/>',
            'Campus Heartthrob vs. Campus Nerd' => '<circle cx="235" cy="300" r="105" fill="'.$accent.'" opacity=".7"/><circle cx="365" cy="300" r="105" fill="#fff" opacity=".18"/><path d="M300 195V405" stroke="#fff" stroke-width="10"/>',
            'The Silent Witness' => '<circle cx="300" cy="300" r="145" fill="'.$accent.'" opacity=".2"/><circle cx="300" cy="300" r="72" fill="'.$accent.'" opacity=".75"/><circle cx="300" cy="300" r="20" fill="#fff"/>',
            "Reborn as the Villain's Daughter" => '<path d="M300 180C230 230 210 330 300 430C390 330 370 230 300 180Z" fill="'.$accent.'" opacity=".75"/><circle cx="300" cy="300" r="55" fill="#fff" opacity=".35"/>',
            'Summer in Siargao' => '<circle cx="300" cy="250" r="75" fill="'.$accent.'"/><path d="M170 420C230 350 370 350 430 420C370 500 230 500 170 420Z" fill="'.$accent.'" opacity=".75"/>',
            'The Vampire Next Door' => '<circle cx="300" cy="300" r="150" fill="'.$accent.'" opacity=".22"/><path d="M300 180C245 230 220 330 300 430C380 330 355 230 300 180Z" fill="'.$accent.'" opacity=".8"/><path d="M270 240L300 300L330 240" fill="#fff"/>',
            'Rules of Falling in Love' => '<rect x="210" y="195" width="180" height="245" rx="12" fill="#fff" opacity=".18"/><path d="M300 390 C250 340 205 300 205 250 C205 210 245 190 300 245 C355 190 395 210 395 250 C395 300 350 340 300 390Z" fill="'.$accent.'" opacity=".9"/>',
            'The Haunted Library' => '<rect x="195" y="210" width="210" height="220" rx="10" fill="'.$accent.'" opacity=".55"/><rect x="230" y="250" width="42" height="180" fill="#fff" opacity=".8"/><rect x="328" y="250" width="42" height="180" fill="#fff" opacity=".65"/>',
            "Don't Fall for the Mean Girl" => '<circle cx="300" cy="300" r="145" fill="'.$accent.'" opacity=".2"/><path d="M210 390L250 215L300 300L350 215L390 390Z" fill="'.$accent.'" opacity=".85"/>',
            default => '<circle cx="300" cy="300" r="130" fill="'.$accent.'" opacity=".7"/>',
        };
    }
}
