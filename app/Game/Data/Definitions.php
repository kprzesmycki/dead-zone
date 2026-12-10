<?php

declare(strict_types=1);

namespace App\Game\Data;

/**
 * Cała treść gry i liczby do strojenia balansu w jednym miejscu.
 *
 * To czyste dane: żadnej logiki i żadnych zależności od Laravela. Cały balans (ceny, koszty
 * budynków, siły frakcji) stroi się tutaj, bez grzebania w algorytmach. Klucze angielskie
 * są identyfikatorami w kodzie i JSON-ie, a polskie teksty ('name', 'desc') trafiają do gracza.
 */
final class Definitions
{
    /** Dzień, po którego przetrwaniu gracz wygrywa grę. */
    public const WIN_DAY = 100;

    /** Co ile dni zmienia się pora roku (po 30 dniach: jesień -> zima -> wiosna -> lato). */
    public const DAYS_PER_SEASON = 30;

    /**
     * Kanoniczna lista surowców. Cały kod iteruje po niej zamiast wymieniać surowce ręcznie,
     * więc dodanie nowego surowca zaczyna się właśnie tutaj.
     */
    public const RESOURCES = ['food', 'water', 'medicine', 'ammo', 'materials', 'fuel', 'artifacts'];

    /** Polskie nazwy surowców wyświetlane graczowi (klucze angielskie są identyfikatorami w kodzie i JSON-ie). */
    public const RESOURCE_NAMES = [
        'food' => 'Jedzenie', 'water' => 'Woda', 'medicine' => 'Medykamenty', 'ammo' => 'Amunicja',
        'materials' => 'Materiały', 'fuel' => 'Paliwo', 'artifacts' => 'Artefakty',
    ];

    /** Zapasy na starcie nowej gry. */
    public const START_RESOURCES = [
        'food' => 40, 'water' => 40, 'medicine' => 6, 'ammo' => 30, 'materials' => 30, 'fuel' => 10, 'artifacts' => 0,
    ];

    /**
     * Umowna wartość wymienna jednostki surowca. W grze nie ma pieniędzy: handel i ocena
     * „uczciwości” wymiany liczą się w tych punktach (lek jest wart 4 jedzenia, artefakt 12).
     */
    public const VALUES = [
        'food' => 1.0, 'water' => 1.0, 'medicine' => 4.0, 'ammo' => 2.0, 'materials' => 1.0, 'fuel' => 2.5, 'artifacts' => 12.0,
    ];

    /** Sześć umiejętności ocalałych. Te same klucze występują w rolach, cechach i testach na wyprawach. */
    public const SKILLS = ['combat', 'stealth', 'scavenging', 'medicine', 'tech', 'farming'];

    /** Zadania, które gracz przydziela osadnikom na dzień (klucz => polska nazwa). Każdy osadnik ma naraz jedno. */
    public const TASKS = [
        'farm' => 'Uprawa', 'water' => 'Woda', 'guard' => 'Straż', 'craft' => 'Rzemiosło',
        'build' => 'Budowa', 'tend' => 'Opieka medyczna', 'rest' => 'Odpoczynek',
    ];

    /** Kolejność pór roku w cyklu. Aktualną porę liczy się z numeru dnia i DAYS_PER_SEASON. */
    public const SEASON_ORDER = ['autumn', 'winter', 'spring', 'summer'];

    /**
     * Parametry pór roku: 'name' (nazwa), 'food' i 'water' (mnożniki produkcji),
     * 'cold' (czy trwa mróz i trzeba spalać paliwo na ogrzewanie).
     * Zima tnie produkcję jedzenia do 35%, więc przed nią trzeba zrobić zapasy.
     */
    public const SEASONS = [
        'autumn' => ['name' => 'Jesień', 'food' => 1.0, 'water' => 1.0, 'cold' => false],
        'winter' => ['name' => 'Zima', 'food' => 0.35, 'water' => 0.9, 'cold' => true],
        'spring' => ['name' => 'Wiosna', 'food' => 0.8, 'water' => 1.2, 'cold' => false],
        'summer' => ['name' => 'Lato', 'food' => 1.2, 'water' => 0.8, 'cold' => false],
    ];

    /**
     * Budynki. Pola każdego wpisu: 'name' (nazwa), 'max' (maksymalny poziom),
     * 'cost' (koszt JEDNEGO poziomu: surowiec => ilość), 'days' (ile dni trwa budowa poziomu),
     * 'desc' (opis dla gracza). Dzielą się na obronę (palisada, wieża), produkcję
     * (farma, filtr, warsztat) i wsparcie (ambulatorium, radiostacja, magazyn).
     */
    public const BUILDINGS = [
        'palisade' => ['name' => 'Palisada', 'max' => 5, 'cost' => ['materials' => 25], 'days' => 2,
            'desc' => 'Obrona przed atakami (+6 na poziom).'],
        'watchtower' => ['name' => 'Wieża strażnicza', 'max' => 3, 'cost' => ['materials' => 20, 'fuel' => 2], 'days' => 2,
            'desc' => 'Obrona (+4 na poziom) i wolniejszy wzrost zagrożenia.'],
        'farm' => ['name' => 'Farma', 'max' => 5, 'cost' => ['materials' => 15, 'water' => 10], 'days' => 2,
            'desc' => 'Produkcja jedzenia.'],
        'filter' => ['name' => 'Stacja filtracji wody', 'max' => 5, 'cost' => ['materials' => 20], 'days' => 2,
            'desc' => 'Produkcja wody.'],
        'clinic' => ['name' => 'Ambulatorium', 'max' => 3, 'cost' => ['materials' => 25, 'medicine' => 3], 'days' => 3,
            'desc' => 'Szybsze leczenie i większa szansa wyleczenia infekcji.'],
        'workshop' => ['name' => 'Warsztat', 'max' => 4, 'cost' => ['materials' => 30], 'days' => 3,
            'desc' => 'Więcej materiałów z rzemiosła.'],
        'radio' => ['name' => 'Radiostacja', 'max' => 3, 'cost' => ['materials' => 30, 'fuel' => 5], 'days' => 3,
            'desc' => 'Wiadomości o frakcjach i ostrzeżenia o nadciągających rajdach.'],
        'storage' => ['name' => 'Magazyn', 'max' => 4, 'cost' => ['materials' => 20], 'days' => 2,
            'desc' => 'Limit zapasów (+100 na poziom).'],
    ];

    /** Poziomy budynków na starcie gry: minimum potrzebne do przetrwania pierwszych dni. */
    public const START_BUILDINGS = ['farm' => 1, 'filter' => 1, 'palisade' => 1];

    /**
     * Role (archetypy) ocalałych. 'task' to domyślne zadanie, a 'skills' to bazowe poziomy
     * umiejętności (0-4). Wyraźne profile sprawiają, że skład ekipy na wyprawę to realna decyzja.
     */
    public const ROLES = [
        'scout' => ['name' => 'Zwiadowca', 'task' => 'guard',
            'skills' => ['combat' => 2, 'stealth' => 4, 'scavenging' => 3, 'medicine' => 0, 'tech' => 1, 'farming' => 1]],
        'soldier' => ['name' => 'Żołnierz', 'task' => 'guard',
            'skills' => ['combat' => 4, 'stealth' => 2, 'scavenging' => 1, 'medicine' => 1, 'tech' => 1, 'farming' => 0]],
        'medic' => ['name' => 'Medyk', 'task' => 'tend',
            'skills' => ['combat' => 1, 'stealth' => 2, 'scavenging' => 2, 'medicine' => 4, 'tech' => 2, 'farming' => 1]],
        'mechanic' => ['name' => 'Mechanik', 'task' => 'water',
            'skills' => ['combat' => 2, 'stealth' => 1, 'scavenging' => 3, 'medicine' => 0, 'tech' => 4, 'farming' => 1]],
        'farmer' => ['name' => 'Rolnik', 'task' => 'farm',
            'skills' => ['combat' => 1, 'stealth' => 1, 'scavenging' => 2, 'medicine' => 1, 'tech' => 1, 'farming' => 4]],
    ];

    /**
     * Cechy losowane ocalałym. 'skills' to premie lub kary do umiejętności, 'stress' to mnożnik
     * przyrostu stresu (powyżej 1 = bardziej podatny), 'morale' to wpływ na morale całej osady.
     * Cechy bez premii (Uzależniony, Dobry kucharz, Chorowity) mają efekty zakodowane w logice dnia.
     */
    public const TRAITS = [
        'veteran' => ['name' => 'Weteran', 'skills' => ['combat' => 2], 'stress' => 0.8, 'morale' => 0],
        'coward' => ['name' => 'Tchórz', 'skills' => ['combat' => -1, 'stealth' => 1], 'stress' => 1.4, 'morale' => 0],
        'addict' => ['name' => 'Uzależniony', 'skills' => [], 'stress' => 1.2, 'morale' => 0],
        'good_cook' => ['name' => 'Dobry kucharz', 'skills' => [], 'stress' => 1.0, 'morale' => 0],
        'paranoid' => ['name' => 'Paranoik', 'skills' => ['stealth' => 1, 'scavenging' => 1], 'stress' => 1.2, 'morale' => -1],
        'optimist' => ['name' => 'Optymista', 'skills' => [], 'stress' => 0.9, 'morale' => 1],
        'sickly' => ['name' => 'Chorowity', 'skills' => [], 'stress' => 1.0, 'morale' => 0],
        'strong' => ['name' => 'Silny', 'skills' => ['combat' => 1, 'scavenging' => 1], 'stress' => 1.0, 'morale' => 0],
        'handy' => ['name' => 'Złota rączka', 'skills' => ['tech' => 2], 'stress' => 1.0, 'morale' => 0],
    ];

    /** Pula imion do generowania ocalałych. */
    public const FIRST_NAMES = ['Marek', 'Ola', 'Kuba', 'Ania', 'Tomek', 'Zosia', 'Piotr', 'Ewa', 'Bartek', 'Magda',
        'Staszek', 'Iga', 'Wojtek', 'Kasia', 'Darek', 'Hania', 'Leszek', 'Julka', 'Rafał', 'Basia', 'Mirek', 'Dorota',
        'Jarek', 'Natalia'];

    /** Pula przydomków (nieodmiennych, żeby komunikaty brzmiały naturalnie), np. Marek „Szczur”. */
    public const NICKNAMES = ['Szczur', 'Doktor', 'Cień', 'Młot', 'Kruk', 'Cichy', 'Lis', 'Gruby', 'Iskra', 'Stary', 'Wąż', 'Sowa'];

    /**
     * Typy lokacji do eksploracji. 'danger' (1-4) to trudność wpływająca na testy i obrażenia,
     * 'zone' oznacza strefę skażoną (anomalie), 'loot' to WAGI losowania surowców
     * (nie procenty, więc nie muszą się sumować do 100), 'names' to nazwy do wylosowania.
     * Każdy ważny surowiec ma „swoje” miejsce (leki: szpital, amunicja: koszary, artefakty: tylko strefa).
     */
    public const LOCATION_TYPES = [
        'supermarket' => ['danger' => 2, 'zone' => false, 'loot' => ['food' => 5, 'water' => 4, 'materials' => 1, 'medicine' => 1],
            'names' => ['Hipermarket przy obwodnicy', 'Osiedlowy sklep', 'Hurtownia spożywcza']],
        'hospital' => ['danger' => 3, 'zone' => false, 'loot' => ['medicine' => 6, 'materials' => 1, 'food' => 1],
            'names' => ['Szpital powiatowy', 'Przychodnia na Lipowej', 'Apteka całodobowa']],
        'barracks' => ['danger' => 4, 'zone' => false, 'loot' => ['ammo' => 6, 'medicine' => 1, 'materials' => 2],
            'names' => ['Koszary 12. Pułku', 'Jednostka wojskowa', 'Punkt kontrolny']],
        'gas_station' => ['danger' => 1, 'zone' => false, 'loot' => ['fuel' => 5, 'food' => 1, 'water' => 1, 'materials' => 1],
            'names' => ['Stacja benzynowa', 'Przydrożny zajazd', 'Baza transportowa']],
        'farmhouse' => ['danger' => 1, 'zone' => false, 'loot' => ['food' => 5, 'water' => 3, 'materials' => 1],
            'names' => ['Opuszczone gospodarstwo', 'Gospodarstwo Nowaków', 'Wiejska spiżarnia']],
        'bunker' => ['danger' => 3, 'zone' => false, 'loot' => ['ammo' => 3, 'food' => 3, 'medicine' => 2, 'fuel' => 1],
            'names' => ['Schron przeciwatomowy', 'Bunkier z czasów zimnej wojny', 'Schron cywilny']],
        'village' => ['danger' => 2, 'zone' => false, 'loot' => ['food' => 2, 'water' => 2, 'materials' => 2, 'medicine' => 1, 'ammo' => 1],
            'names' => ['Wieś Zaleszany', 'Opuszczona osada', 'Domki letniskowe']],
        'factory' => ['danger' => 3, 'zone' => false, 'loot' => ['materials' => 6, 'fuel' => 2],
            'names' => ['Zakłady metalurgiczne', 'Fabryka mebli', 'Stara cegielnia']],
        'anomaly_field' => ['danger' => 4, 'zone' => true, 'loot' => ['artifacts' => 5, 'materials' => 1],
            'names' => ['Pole anomalii', 'Skażona dolina', 'Spalony las']],
    ];

    /** Widełki [min, max] ilości surowca przypadające na jedno losowanie łupu. */
    public const LOOT_AMOUNT = [
        'food' => [3, 8], 'water' => [3, 8], 'medicine' => [1, 2], 'ammo' => [3, 7],
        'materials' => [4, 10], 'fuel' => [2, 5], 'artifacts' => [1, 1],
    ];

    /**
     * Frakcje sterowane przez komputer. Pola: 'name' i 'archetype' (opis), 'strength' (siła militarna),
     * 'supplies' (zapasy), 'aggr' (agresywność 0-1), 'rel' (startowy stosunek do gracza, -100..100),
     * 'controls' (typy lokacji kontrolowanych na mapie) oraz 'weights' - „osobowość” AI: jak bardzo
     * frakcja lubi daną akcję (rozwój, ekspansja, wojna, rajd, handel, danina). Waga 0.0 wyłącza akcję.
     */
    public const FACTIONS = [
        'garrison' => ['name' => 'Garnizon', 'archetype' => 'Wojsko', 'strength' => 60, 'supplies' => 50, 'aggr' => 0.5, 'rel' => 0,
            'weights' => ['develop' => 0.6, 'expand' => 1.0, 'war' => 0.8, 'raid' => 0.3, 'trade' => 0.0, 'tribute' => 0.6],
            'controls' => ['barracks']],
        'caravan' => ['name' => 'Karawana', 'archetype' => 'Handlarze', 'strength' => 25, 'supplies' => 70, 'aggr' => 0.1, 'rel' => 10,
            'weights' => ['develop' => 1.0, 'expand' => 0.2, 'war' => 0.1, 'raid' => 0.0, 'trade' => 1.6, 'tribute' => 0.0],
            'controls' => []],
        'wolves' => ['name' => 'Wilki', 'archetype' => 'Bandyci', 'strength' => 40, 'supplies' => 25, 'aggr' => 0.8, 'rel' => -30,
            'weights' => ['develop' => 0.5, 'expand' => 0.5, 'war' => 0.7, 'raid' => 1.4, 'trade' => 0.0, 'tribute' => 0.9],
            'controls' => ['factory', 'gas_station']],
        'institute' => ['name' => 'Instytut', 'archetype' => 'Naukowcy', 'strength' => 20, 'supplies' => 40, 'aggr' => 0.15, 'rel' => 0,
            'weights' => ['develop' => 1.3, 'expand' => 0.4, 'war' => 0.1, 'raid' => 0.0, 'trade' => 0.7, 'tribute' => 0.0],
            'controls' => ['anomaly_field']],
        'hope' => ['name' => 'Nadzieja', 'archetype' => 'Osada', 'strength' => 30, 'supplies' => 40, 'aggr' => 0.2, 'rel' => 15,
            'weights' => ['develop' => 1.2, 'expand' => 0.4, 'war' => 0.2, 'raid' => 0.0, 'trade' => 0.5, 'tribute' => 0.0],
            'controls' => ['village']],
    ];

    /** Surowiec, który frakcja chętnie kupuje po wyższej cenie (zachęta do handlu z konkretną frakcją). */
    public const FACTION_PREFERS = ['institute' => 'artifacts', 'garrison' => 'ammo'];

    /** Startowe relacje MIĘDZY frakcjami jako trójki [frakcja A, frakcja B, wartość od -100 do 100]. */
    public const FACTION_RELATIONS = [
        ['garrison', 'wolves', -50], ['garrison', 'institute', 10], ['garrison', 'caravan', 10], ['garrison', 'hope', -5],
        ['wolves', 'caravan', -40], ['wolves', 'hope', -40], ['wolves', 'institute', -20],
        ['caravan', 'hope', 20], ['caravan', 'institute', 10], ['hope', 'institute', 0],
    ];
}
