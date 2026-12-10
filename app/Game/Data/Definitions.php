<?php

declare(strict_types=1);

namespace App\Game\Data;

/**
 * Cała treść i liczby do strojenia balansu w jednym miejscu.
 * To czyste dane: żadnej logiki, żadnych zależności od Laravela.
 */
final class Definitions
{
    public const WIN_DAY = 100;
    public const DAYS_PER_SEASON = 30;

    public const RESOURCES = ['food', 'water', 'medicine', 'ammo', 'materials', 'fuel', 'artifacts'];

    public const RESOURCE_NAMES = [
        'food' => 'Jedzenie', 'water' => 'Woda', 'medicine' => 'Medykamenty', 'ammo' => 'Amunicja',
        'materials' => 'Materiały', 'fuel' => 'Paliwo', 'artifacts' => 'Artefakty',
    ];

    public const START_RESOURCES = [
        'food' => 40, 'water' => 40, 'medicine' => 6, 'ammo' => 30, 'materials' => 30, 'fuel' => 10, 'artifacts' => 0,
    ];

    /** Wartość wymienna jednostki (do handlu). */
    public const VALUES = [
        'food' => 1.0, 'water' => 1.0, 'medicine' => 4.0, 'ammo' => 2.0, 'materials' => 1.0, 'fuel' => 2.5, 'artifacts' => 12.0,
    ];

    public const SKILLS = ['combat', 'stealth', 'scavenging', 'medicine', 'tech', 'farming'];

    public const TASKS = [
        'farm' => 'Uprawa', 'water' => 'Woda', 'guard' => 'Straż', 'craft' => 'Rzemiosło',
        'build' => 'Budowa', 'tend' => 'Opieka medyczna', 'rest' => 'Odpoczynek',
    ];

    public const SEASON_ORDER = ['autumn', 'winter', 'spring', 'summer'];

    public const SEASONS = [
        'autumn' => ['name' => 'Jesień', 'food' => 1.0, 'water' => 1.0, 'cold' => false],
        'winter' => ['name' => 'Zima', 'food' => 0.35, 'water' => 0.9, 'cold' => true],
        'spring' => ['name' => 'Wiosna', 'food' => 0.8, 'water' => 1.2, 'cold' => false],
        'summer' => ['name' => 'Lato', 'food' => 1.2, 'water' => 0.8, 'cold' => false],
    ];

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

    public const START_BUILDINGS = ['farm' => 1, 'filter' => 1, 'palisade' => 1];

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

    public const FIRST_NAMES = ['Marek', 'Ola', 'Kuba', 'Ania', 'Tomek', 'Zosia', 'Piotr', 'Ewa', 'Bartek', 'Magda',
        'Staszek', 'Iga', 'Wojtek', 'Kasia', 'Darek', 'Hania', 'Leszek', 'Julka', 'Rafał', 'Basia', 'Mirek', 'Dorota',
        'Jarek', 'Natalia'];

    public const NICKNAMES = ['Szczur', 'Doktor', 'Cień', 'Młot', 'Kruk', 'Cichy', 'Lis', 'Gruby', 'Iskra', 'Stary', 'Wąż', 'Sowa'];

    /**
     * Typy lokacji. 'loot' = wagi surowców, 'danger' = trudność, 'zone' = strefa skażona (anomalie).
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

    /** Zakres ilości na jedno losowanie łupu. */
    public const LOOT_AMOUNT = [
        'food' => [3, 8], 'water' => [3, 8], 'medicine' => [1, 2], 'ammo' => [3, 7],
        'materials' => [4, 10], 'fuel' => [2, 5], 'artifacts' => [1, 1],
    ];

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

    /** Zasób, który frakcja chętnie kupuje po wyższej cenie. */
    public const FACTION_PREFERS = ['institute' => 'artifacts', 'garrison' => 'ammo'];

    /** Relacje startowe między frakcjami [a, b, wartość]. */
    public const FACTION_RELATIONS = [
        ['garrison', 'wolves', -50], ['garrison', 'institute', 10], ['garrison', 'caravan', 10], ['garrison', 'hope', -5],
        ['wolves', 'caravan', -40], ['wolves', 'hope', -40], ['wolves', 'institute', -20],
        ['caravan', 'hope', 20], ['caravan', 'institute', 10], ['hope', 'institute', 0],
    ];
}
