<?php

namespace App\Services\Coth;

class CothDrinkCatalog
{
    public function all()
    {
        return array(
            array('code' => 'jw-blue', 'name' => 'JW Blue Label', 'category' => 'Our Scotch', 'price' => 2300000),
            array('code' => 'jw-18', 'name' => 'JW Aged 18yrs', 'category' => 'Our Scotch', 'price' => 90000),
            array('code' => 'jw-double-black', 'name' => 'JW Double Black', 'category' => 'Our Scotch', 'price' => 60000),
            array('code' => 'jw-black', 'name' => 'JW Black Label', 'category' => 'Our Scotch', 'price' => 45000),
            array('code' => 'macallan-12', 'name' => 'Macallan 12yrs', 'category' => 'Our Scotch', 'price' => 70000),
            array('code' => 'macallan-15', 'name' => 'Macallan 15yrs', 'category' => 'Our Scotch', 'price' => 90000),
            array('code' => 'glen-12', 'name' => 'Glenfiddich 12yrs', 'category' => 'Our Scotch', 'price' => 55000),
            array('code' => 'glen-15', 'name' => 'Glenfiddich 15yrs', 'category' => 'Our Scotch', 'price' => 65000),
            array('code' => 'chivas-12', 'name' => 'Chivas 12yrs', 'category' => 'Our Scotch', 'price' => 45000),
            array('code' => 'chivas-15', 'name' => 'Chivas 15yrs', 'category' => 'Our Scotch', 'price' => 60000),
            array('code' => 'chivas-18', 'name' => 'Chivas 18yrs', 'category' => 'Our Scotch', 'price' => 75000),
            array('code' => 'remy-xo', 'name' => 'Rémy Martin XO', 'category' => 'Our Cognac', 'price' => 200000),
            array('code' => 'remy-vsop', 'name' => 'Rémy Martin VSOP', 'category' => 'Our Cognac', 'price' => 70000),
            array('code' => 'remy-1738', 'name' => 'Rémy Martin 1738', 'category' => 'Our Cognac', 'price' => 75000),
            array('code' => 'remy-vs', 'name' => 'Rémy Martin VS', 'category' => 'Our Cognac', 'price' => 50000),
            array('code' => 'martell-blue', 'name' => 'Martell Blue Swift', 'category' => 'Our Cognac', 'price' => 90000),
            array('code' => 'martell-vs', 'name' => 'Martell VS', 'category' => 'Our Cognac', 'price' => 60000),
            array('code' => 'dom-perignon', 'name' => 'Dom Pérignon', 'category' => 'Our Champagne', 'price' => 220000),
            array('code' => 'ruinart-blanc', 'name' => 'Ruinart Blanc de Blanc', 'category' => 'Our Champagne', 'price' => 120000),
            array('code' => 'ruinart-brut', 'name' => 'Ruinart Brut', 'category' => 'Our Champagne', 'price' => 80000),
            array('code' => 'veuve-rich', 'name' => 'Veuve Clicquot Rich', 'category' => 'Our Champagne', 'price' => 120000),
            array('code' => 'veuve-brut', 'name' => 'Veuve Brut', 'category' => 'Our Champagne', 'price' => 80000),
            array('code' => 'moet-nectar', 'name' => 'Moët Nectar', 'category' => 'Our Champagne', 'price' => 75000),
            array('code' => 'moet-brut', 'name' => 'Moët Brut', 'category' => 'Our Champagne', 'price' => 70000),
            array('code' => 'belaire', 'name' => 'Belaire', 'category' => 'Our Champagne', 'price' => 55000),
            array('code' => 'blue-nun', 'name' => 'Blue Nun', 'category' => 'Our Champagne', 'price' => 50000),
            array('code' => 'azul', 'name' => 'Azul', 'category' => 'Our Tequila', 'price' => 400000),
            array('code' => 'don-julio', 'name' => 'Don Julio', 'category' => 'Our Tequila', 'price' => 200000),
        );
    }

    public function groups()
    {
        $groups = array();
        foreach ($this->all() as $drink) {
            $groups[$drink['category']][] = array(
                'code' => $drink['code'],
                'name' => $drink['name'],
                'image' => $this->imageUrl($drink['code']),
            );
        }

        return $groups;
    }

    // Prefer the background-free PNG when one exists; otherwise use the original
    // photo. A handful of bottles only have low-resolution source shots that do
    // not cut cleanly, so they keep their framed JPG.
    protected function imageUrl($code)
    {
        $ext = is_file(public_path('branding/coth-drinks/'.$code.'.png')) ? 'png' : 'jpg';

        return url('public/branding/coth-drinks/'.$code.'.'.$ext);
    }

    public function codes($picked)
    {
        if (! is_array($picked)) {
            return array();
        }
        $known = array();
        foreach ($this->all() as $drink) {
            $known[$drink['code']] = true;
        }
        $codes = array();
        foreach ($picked as $code) {
            $code = trim((string) $code);
            if ($code === '' || empty($known[$code]) || isset($codes[$code])) {
                continue;
            }
            $codes[$code] = true;
            if (count($codes) >= 20) {
                break;
            }
        }

        return array_keys($codes);
    }

    public function resolve(array $codes)
    {
        $wanted = array();
        foreach ($codes as $code) {
            $wanted[(string) $code] = true;
        }
        $rows = array();
        foreach ($this->all() as $drink) {
            if (! empty($wanted[$drink['code']])) {
                $rows[] = $drink;
            }
        }

        return $rows;
    }
}
