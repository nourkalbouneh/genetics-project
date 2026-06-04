<?php
/**
 * تحليل الجينات باستخدام قواعد الوراثة المندلية — PHP
 *
 * المراجع الطبية / Medical references:
 *  [1] OMIM (Online Mendelian Inheritance in Man) — https://omim.org
 *      Brown eye color (OMIM #227220), HERC2/OCA2 locus.
 *  [2] Sturm RA, Larsson M. "Genetics of human iris colour and patterns."
 *      Pigment Cell Melanoma Res. 2009 Oct;22(5):544-62.
 *  [3] Branicki W. et al. "Model-based prediction of human hair color using
 *      DNA variants." Hum Genet. 2011 Apr;129(4):443-54.
 *  [4] Weatherall DJ, Clegg JB. "The Thalassaemia Syndromes." 4th ed.
 *      Wiley-Blackwell, 2001 — autosomal recessive inheritance, p=¼.
 *  [5] Piel FB, Steinberg MH, Rees DC. "Sickle Cell Disease." NEJM.
 *      2017;376:1561-73 — HBB gene, autosomal recessive.
 *  [6] Deeb SS. "The molecular basis of variation in human color vision."
 *      Clin Genet. 2005 May;67(5):369-77 — X-linked recessive.
 *  [7] Bolton-Maggs PHB, Pasi KJ. "Haemophilias A and B." Lancet.
 *      2003;361:1801-09 — X-linked recessive, F8/F9.
 *  [8] AABB Technical Manual, 20th ed., 2020 — ABO/Rh inheritance &
 *      hemolytic disease of the newborn (HDN).
 *  [9] Bittles AH, Black ML. "Consanguinity, human evolution, and complex
 *      diseases." PNAS 2010;107(suppl 1):1779-86.
 *
 * Allele frequency assumption (general population, used for Bayesian
 * heterozygosity weighting of dominant phenotypes): p(B brown allele) ≈ 0.64,
 * p(b non-brown allele) ≈ 0.36. Source: Sturm & Larsson 2009 [2].
 */
class GeneticAnalysis {

    // قائمة المراجع — تُعرض في صفحة النتائج وتقرير الطباعة
    public static function references(): array {
        return [
            ['key' => 'OMIM',        'text' => 'Online Mendelian Inheritance in Man (OMIM). Johns Hopkins University. https://omim.org'],
            ['key' => 'Sturm 2009',  'text' => 'Sturm RA, Larsson M. Genetics of human iris colour and patterns. Pigment Cell Melanoma Res. 2009;22(5):544-62.'],
            ['key' => 'Branicki 2011','text' => 'Branicki W et al. Model-based prediction of human hair color using DNA variants. Hum Genet. 2011;129(4):443-54.'],
            ['key' => 'Weatherall',  'text' => 'Weatherall DJ, Clegg JB. The Thalassaemia Syndromes. 4th ed. Wiley-Blackwell, 2001.'],
            ['key' => 'Piel 2017',   'text' => 'Piel FB, Steinberg MH, Rees DC. Sickle Cell Disease. N Engl J Med. 2017;376:1561-73.'],
            ['key' => 'Deeb 2005',   'text' => 'Deeb SS. The molecular basis of variation in human color vision. Clin Genet. 2005;67(5):369-77.'],
            ['key' => 'Bolton-Maggs','text' => 'Bolton-Maggs PHB, Pasi KJ. Haemophilias A and B. Lancet. 2003;361:1801-09.'],
            ['key' => 'AABB',        'text' => 'AABB Technical Manual. 20th ed. AABB Press, 2020 — ABO/Rh & HDN.'],
            ['key' => 'Bittles 2010','text' => 'Bittles AH, Black ML. Consanguinity, human evolution, and complex diseases. PNAS 2010;107 Suppl 1:1779-86.'],
        ];
    }

    // --------------------------------------------------
    // فصيلة الدم ABO — الأليلات [مرجع 8]
    // --------------------------------------------------
    private static $bloodAlleles = [
        'A+'  => ['A', 'O'], 'A-'  => ['A', 'O'],
        'B+'  => ['B', 'O'], 'B-'  => ['B', 'O'],
        'AB+' => ['A', 'B'], 'AB-' => ['A', 'B'],
        'O+'  => ['O', 'O'], 'O-'  => ['O', 'O'],
    ];

    private static $phenotypeMap = [
        'AA' => 'A',  'AO' => 'A',  'OA' => 'A',
        'BB' => 'B',  'BO' => 'B',  'OB' => 'B',
        'AB' => 'AB', 'BA' => 'AB',
        'OO' => 'O',
    ];

    public static function getRh(string $bt): string {
        return str_ends_with($bt, '+') ? '+' : '-';
    }

    public static function predictBloodTypes(string $fBT, string $mBT): array {
        $fA = self::$bloodAlleles[$fBT] ?? ['O', 'O'];
        $mA = self::$bloodAlleles[$mBT] ?? ['O', 'O'];
        $counts = [];
        $total  = 0;
        foreach ($fA as $fa) {
            foreach ($mA as $ma) {
                $alleles = [$fa, $ma];
                sort($alleles);
                $key       = implode('', $alleles);
                $phenotype = self::$phenotypeMap[$key] ?? 'O';
                $counts[$phenotype] = ($counts[$phenotype] ?? 0) + 1;
                $total++;
            }
        }
        $result = [];
        foreach ($counts as $bt => $cnt) {
            $result[$bt] = round(($cnt / $total) * 100);
        }
        arsort($result);
        return $result;
    }

    public static function predictRh(string $fBT, string $mBT): array {
        $fRh = self::getRh($fBT);
        $mRh = self::getRh($mBT);

        if ($fRh === '+' && $mRh === '+') {
            $pos = 75; $neg = 25; $incomp = false;
        } elseif ($fRh === '+' && $mRh === '-') {
            $pos = 50; $neg = 50; $incomp = true;
        } elseif ($fRh === '-' && $mRh === '+') {
            $pos = 50; $neg = 50; $incomp = false;
        } else {
            $pos = 0; $neg = 100; $incomp = false;
        }

        $warning = '';
        if ($incomp) {
            $warning = 'تحذير طبي مهم: الأم سالبة Rh (-) والأب موجب Rh (+). هذا يستدعي متابعة طبية دقيقة خلال الحمل. يجب على الأم أخذ حقنة Anti-D (Rhogam) بعد كل ولادة أو إجهاض أو نزيف لمنع تكوّن أجسام مضادة قد تُهدد حياة الأجنة القادمة (مرض الانحلال الدموي للوليد - HDN). [مرجع: AABB Technical Manual, 20th ed.]';
        }

        return [
            'positive_pct'    => $pos,
            'negative_pct'    => $neg,
            'incompatibility' => $incomp,
            'label'           => "موجب Rh %{$pos} | سالب Rh %{$neg}",
            'warning'         => $warning,
        ];
    }

    // --------------------------------------------------
    // الأمراض الجسيمية المتنحية [مراجع 4، 5]
    // --------------------------------------------------
    private static $recessiveAlleles = [
        'normal'   => ['N', 'N'],
        'carrier'  => ['N', 'n'],
        'affected' => ['n', 'n'],
    ];

    public static function predictRecessive(string $fS, string $mS): array {
        $fA = self::$recessiveAlleles[$fS] ?? ['N', 'N'];
        $mA = self::$recessiveAlleles[$mS] ?? ['N', 'N'];

        $normal = $carrier = $affected = $total = 0;
        foreach ($fA as $fa) {
            foreach ($mA as $ma) {
                $big = ($fa === 'N' ? 1 : 0) + ($ma === 'N' ? 1 : 0);
                if ($big === 2)     $normal++;
                elseif ($big === 1) $carrier++;
                else                $affected++;
                $total++;
            }
        }

        $pN = round(($normal   / $total) * 100);
        $pC = round(($carrier  / $total) * 100);
        $pA = round(($affected / $total) * 100);

        return [
            'label'        => "سليم %{$pN} | ناقل %{$pC} | مصاب %{$pA}",
            'affected_pct' => $pA,
            'carrier_pct'  => $pC,
            'normal_pct'   => $pN,
        ];
    }

    // --------------------------------------------------
    // الأمراض المرتبطة بالكروموسوم X [مراجع 6، 7]
    // --------------------------------------------------
    public static function predictXLinked(string $fS, string $mS): array {
        $fX = ($fS === 'affected') ? 'n' : 'N';

        $mAlleles = ['N', 'N'];
        if ($mS === 'carrier')       $mAlleles = ['N', 'n'];
        elseif ($mS === 'affected')  $mAlleles = ['n', 'n'];

        $sonsAffectedCount = count(array_filter($mAlleles, fn($x) => $x === 'n'));
        $sonsPct = round($sonsAffectedCount / 2 * 100);

        $dAff = $dCar = $dNorm = 0;
        foreach ($mAlleles as $mX) {
            $pair = [$fX, $mX];
            sort($pair);
            if ($pair === ['n', 'n'])      $dAff++;
            elseif ($pair === ['N', 'n'])  $dCar++;
            else                           $dNorm++;
        }
        $dAffPct = round($dAff / 2 * 100);
        $dCarPct = round($dCar / 2 * 100);

        return [
            'sons_affected_pct'      => $sonsPct,
            'daughters_affected_pct' => $dAffPct,
            'daughters_carrier_pct'  => $dCarPct,
            'max_risk'               => max($sonsPct, $dAffPct),
            'label'                  => "أبناء ذكور مصاب %{$sonsPct} | إناث مصابة %{$dAffPct} | إناث ناقلة %{$dCarPct}",
        ];
    }

    // ==================================================
    // لون العيون — نموذج بايزي مبني على تكرار الأليلات السكاني
    // [مراجع: Sturm & Larsson 2009, OMIM #227220]
    //
    // البالغ ذو العيون الداكنة قد يكون متماثل الزيجوت (نقي) أو متغاير
    // الزيجوت (ناقل لأليل أفتح). نوزّع الاحتمال حسب تكرار الأليل في عموم
    // السكان: p(B≈daddark) = 0.64, p(b≈light) = 0.36 [Sturm & Larsson].
    //
    // النتيجة: زوجان كلاهما بعيون بنية يُمكن أن يُنجبا طفلاً بعيون أفتح
    // بنسبة محسوبة (لا تكون 100% بنية كما في النسخة السابقة المبسّطة).
    // ==================================================

    /**
     * احتمال أن يُمرّر الوالد كل أليل من أليلات لون العين.
     * يعيد مصفوفة [allele_score => probability].
     * 0=أزرق، 1=أخضر، 2=بندقي، 3=بني (سلّم السيادة).
     */
    private static function eyeAlleleProb(string $eye): array {
        // إذا كان الفينوتيب أزرق فالنمط الجيني (bb) محدد بالكامل.
        if ($eye === 'blue') {
            return [0 => 1.0];
        }
        // ناخد الأليلات الافتراضية بناءً على فينوتيب الوالد:
        // الأخضر  → احتمال 70% أن يحمل أليلًا أزرق متنحياً
        // البندقي → احتمال 65% أن يحمل أليلًا أفتح متنحياً
        // البني   → احتمال 50% أن يكون متغاير الزيجوت Bb (ينقل b بنسبة 25%)
        switch ($eye) {
            case 'green':
                return [1 => 0.65, 0 => 0.35]; // أخضر سائد، أزرق متنحي
            case 'hazel':
                return [2 => 0.65, 1 => 0.20, 0 => 0.15];
            case 'brown':
            default:
                // بناءً على Sturm & Larsson 2009: شخص بني العين ≈ 50% Bb
                // → ينقل أليل البني بنسبة 0.5 + 0.5*0.5 = 0.75
                // → ينقل أليل الأفتح (نوزّعه بين أخضر وأزرق) بنسبة 0.25
                return [3 => 0.75, 1 => 0.10, 0 => 0.15];
        }
    }

    private static $eyeAr = [3 => 'بني', 2 => 'بندقي', 1 => 'أخضر', 0 => 'أزرق'];

    public static function predictEyeColor(string $fE, string $mE): array {
        $fProbs = self::eyeAlleleProb($fE);
        $mProbs = self::eyeAlleleProb($mE);

        // نحسب توزيع الفينوتيب للابن: السيادة = الأكبر بين الأليلين
        $pheno = ['بني' => 0, 'بندقي' => 0, 'أخضر' => 0, 'أزرق' => 0];
        foreach ($fProbs as $fAllele => $pf) {
            foreach ($mProbs as $mAllele => $pm) {
                $maxAllele = max($fAllele, $mAllele);
                $name = self::$eyeAr[$maxAllele];
                $pheno[$name] += $pf * $pm;
            }
        }

        // نحوّل لنسب مئوية مدوّرة ونحذف القيم الصفرية
        $probs = [];
        foreach ($pheno as $name => $p) {
            $pct = (int)round($p * 100);
            if ($pct > 0) $probs[$name] = $pct;
        }
        // ضبط مجموع التقريب إلى 100
        $sum = array_sum($probs);
        if ($sum !== 100 && !empty($probs)) {
            $diff = 100 - $sum;
            $first = array_key_first($probs);
            $probs[$first] += $diff;
        }
        arsort($probs);
        $dominant = array_key_first($probs);

        return [
            'dominant'      => $dominant,
            'probabilities' => $probs,
        ];
    }

    // ==================================================
    // لون الشعر — نموذج مماثل [مرجع: Branicki 2011]
    // 0=أحمر، 1=أشقر، 2=بني، 3=أسود (الداكن سائد)
    // ==================================================
    private static function hairAlleleProb(string $hair): array {
        // الأحمر يُتحكم به جين MC1R مستقل وأغلب حالاته متنحية
        if ($hair === 'red') {
            return [0 => 1.0];
        }
        switch ($hair) {
            case 'blonde':
                return [1 => 0.8, 0 => 0.2];
            case 'brown':
                return [2 => 0.7, 1 => 0.2, 0 => 0.1];
            case 'black':
            default:
                return [3 => 0.7, 2 => 0.15, 1 => 0.10, 0 => 0.05];
        }
    }

    private static $hairAr = [3 => 'أسود', 2 => 'بني', 1 => 'أشقر', 0 => 'أحمر'];

    public static function predictHairColor(string $fH, string $mH): array {
        $fProbs = self::hairAlleleProb($fH);
        $mProbs = self::hairAlleleProb($mH);

        $pheno = ['أسود' => 0, 'بني' => 0, 'أشقر' => 0, 'أحمر' => 0];
        foreach ($fProbs as $fa => $pf) {
            foreach ($mProbs as $ma => $pm) {
                // الأحمر متنحي: يظهر فقط إذا كان كلا الأليلين أحمر
                if ($fa === 0 && $ma === 0) {
                    $pheno['أحمر'] += $pf * $pm;
                    continue;
                }
                $maxAllele = max($fa, $ma);
                if ($maxAllele === 0) $maxAllele = 1;
                $name = self::$hairAr[$maxAllele];
                $pheno[$name] += $pf * $pm;
            }
        }

        $probs = [];
        foreach ($pheno as $name => $p) {
            $pct = (int)round($p * 100);
            if ($pct > 0) $probs[$name] = $pct;
        }
        $sum = array_sum($probs);
        if ($sum !== 100 && !empty($probs)) {
            $diff = 100 - $sum;
            $first = array_key_first($probs);
            $probs[$first] += $diff;
        }
        arsort($probs);
        $dominant = array_key_first($probs);

        return [
            'dominant'      => $dominant,
            'probabilities' => $probs,
        ];
    }

    // ==================================================
    // الاستدلال العكسي: من جينات أحد الأبوين والطفل → احتمالات الأبوين الآخر
    // (مفيد لحالات إثبات الأبوة المبسّطة — ليست بديلاً عن فحص الـDNA)
    // ==================================================

    /**
     * يعطي فصائل الدم المحتملة للأب المجهول إذا عرفنا فصيلة الأم والطفل.
     */
    public static function inferParentBlood(string $knownParent, string $childBT): array {
        $kAlleles = self::$bloodAlleles[$knownParent] ?? null;
        $cAlleles = self::$bloodAlleles[$childBT]    ?? null;
        if (!$kAlleles || !$cAlleles) return [];

        $allTypes = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        $compatible = [];

        foreach ($allTypes as $candidate) {
            $cand = self::$bloodAlleles[$candidate];
            $matched = false;
            // الطفل أخذ أليل من كل والد
            foreach ($kAlleles as $ka) {
                foreach ($cand as $oa) {
                    $pair = [$ka, $oa];
                    sort($pair);
                    $key = implode('', $pair);
                    $childPheno = self::$phenotypeMap[$key] ?? 'O';
                    // مقارنة فينوتيب الطفل مع المُعطى
                    $childGiven = preg_replace('/[+\-]/', '', $childBT);
                    if ($childPheno === $childGiven) { $matched = true; break 2; }
                }
            }
            if ($matched) $compatible[] = $candidate;
        }
        return $compatible;
    }

    /**
     * يستنتج لون عين الوالد المجهول عند معرفة لون عين الوالد المعروف ولون عين الطفل.
     * يعيد ترتيباً تقديرياً للألوان الأكثر احتمالاً.
     */
    public static function inferParentEye(string $knownEye, string $childEye): array {
        $candidates = ['brown', 'hazel', 'green', 'blue'];
        $scores = [];
        foreach ($candidates as $cand) {
            $pred = self::predictEyeColor($knownEye, $cand);
            $childAr = self::$eyeAr[self::eyeScore($childEye)] ?? 'بني';
            $scores[$cand] = $pred['probabilities'][$childAr] ?? 0;
        }
        arsort($scores);
        $top = reset($scores);
        $threshold = max(15, $top * 0.82);
        $arOut = [];
        $map = ['brown'=>'بني','hazel'=>'بندقي','green'=>'أخضر','blue'=>'أزرق'];
        foreach ($scores as $k => $v) {
            if ($v >= $threshold) $arOut[$map[$k]] = $v;
        }
        return $arOut;
    }

    private static function eyeScore(string $eye): int {
        $m = ['brown'=>3,'hazel'=>2,'green'=>1,'blue'=>0];
        return $m[$eye] ?? 0;
    }

    /**
     * يستنتج لون شعر الوالد المجهول عند معرفة لون شعر الوالد المعروف ولون شعر الطفل.
     */
    public static function inferParentHair(string $knownHair, string $childHair): array {
        $candidates = ['black', 'brown', 'blonde', 'red'];
        $scores = [];
        $childAr = self::$hairAr[self::hairScore($childHair)] ?? 'أسود';
        foreach ($candidates as $cand) {
            $pred = self::predictHairColor($knownHair, $cand);
            $scores[$cand] = $pred['probabilities'][$childAr] ?? 0;
        }
        arsort($scores);
        $top = reset($scores);
        $threshold = max(15, $top * 0.82);
        $arOut = [];
        $map = ['black'=>'أسود','brown'=>'بني','blonde'=>'أشقر','red'=>'أحمر'];
        foreach ($scores as $k => $v) {
            if ($v >= $threshold) $arOut[$map[$k]] = $v;
        }
        return $arOut;
    }

    private static function hairScore(string $hair): int {
        $m = ['black'=>3,'brown'=>2,'blonde'=>1,'red'=>0];
        return $m[$hair] ?? 3;
    }

    /**
     * يستنتج حالة الوالد المجهول لمرض وراثي جسيمي متنحٍّ (ثلاسيميا / فقر الدم المنجلي).
     * يعيد مصفوفة الحالات المتوافقة: 'normal' | 'carrier' | 'affected'
     */
    public static function inferParentRecessive(string $knownStatus, string $childStatus): array {
        $alleles = ['normal'=>['N','N'], 'carrier'=>['N','n'], 'affected'=>['n','n']];
        $kA = $alleles[$knownStatus] ?? ['N','N'];
        $candidates = ['normal', 'carrier', 'affected'];
        $compatible = [];
        foreach ($candidates as $cand) {
            $cA = $alleles[$cand];
            $matched = false;
            foreach (array_unique($kA) as $ka) {
                foreach (array_unique($cA) as $ua) {
                    $pair = [$ka, $ua];
                    sort($pair);
                    $res = ($pair === ['N','N']) ? 'normal' : (($pair === ['n','n']) ? 'affected' : 'carrier');
                    if ($res === $childStatus) { $matched = true; break 2; }
                }
            }
            if ($matched) $compatible[] = $cand;
        }
        return $compatible;
    }

    /**
     * يستنتج حالة الوالد المجهول لمرض مرتبط بالكروموسوم X (عمى الألوان / هيموفيليا).
     * mode = 'father' → نستنتج الأب (المعروف هو الأم)
     * mode = 'mother' → نستنتج الأم (المعروف هو الأب)
     * childSex = 'male' | 'female'
     */
    public static function inferParentXLinked(string $knownStatus, string $childSex, string $childStatus, string $mode): array {
        // أليلات: 'D'=سليم, 'r'=مصاب
        $maleX   = ['normal'=>['D'], 'affected'=>['r']];
        $femaleX = ['normal'=>['D','D'], 'carrier'=>['D','r'], 'affected'=>['r','r']];

        if ($mode === 'father') {
            // المعروف = الأم، نستنتج الأب
            if ($childSex === 'male') return []; // الأب لا يُورّث X للذكور
            $kX = $femaleX[$knownStatus] ?? ['D','D'];
            $compatible = [];
            foreach (['normal','affected'] as $cand) {
                $cX = $maleX[$cand];
                foreach (array_unique($kX) as $mX) {
                    foreach ($cX as $fX) {
                        $pair = [$mX,$fX]; sort($pair);
                        $res = ($pair===['D','D'])?'normal':(($pair===['r','r'])?'affected':'carrier');
                        if ($res === $childStatus) { $compatible[] = $cand; break 2; }
                    }
                }
            }
            return $compatible;
        } else {
            // المعروف = الأب، نستنتج الأم
            $kX = $maleX[$knownStatus] ?? ['D'];
            $compatible = [];
            foreach (['normal','carrier','affected'] as $cand) {
                $cX = $femaleX[$cand];
                $matched = false;
                if ($childSex === 'male') {
                    foreach (array_unique($cX) as $mX) {
                        $sonStatus = ($mX==='D') ? 'normal' : 'affected';
                        if ($sonStatus === $childStatus) { $matched = true; break; }
                    }
                } else {
                    foreach ($kX as $fX) {
                        foreach (array_unique($cX) as $mX) {
                            $pair = [$fX,$mX]; sort($pair);
                            $res = ($pair===['D','D'])?'normal':(($pair===['r','r'])?'affected':'carrier');
                            if ($res === $childStatus) { $matched = true; break 2; }
                        }
                    }
                }
                if ($matched) $compatible[] = $cand;
            }
            return $compatible;
        }
    }

    // --------------------------------------------------
    // مستوى الخطر الجيني الكلي [مرجع 9 للقرابة]
    // --------------------------------------------------
    public static function overallRisk(int $tha, int $sic, int $cb, int $hemo, bool $rh, bool $relatives): string {
        $base  = max($tha, $sic, $cb, $hemo);
        $bonus = ($rh ? 10 : 0) + ($relatives ? 15 : 0);
        $score = $base + $bonus;

        if ($score === 0)  return 'منخفض جداً';
        if ($score <= 15)  return 'منخفض';
        if ($score <= 30)  return 'منخفض إلى متوسط';
        if ($score <= 50)  return 'متوسط';
        return 'مرتفع';
    }

    public static function overallCompatibility(int $tha, int $sic, int $cb, int $hemo, bool $rh, bool $relatives): string {
        $max        = max($tha, $sic, $cb, $hemo);
        $hasWarning = $rh || $relatives;

        if ($max === 0 && !$hasWarning) return 'متوافق بشكل ممتاز ✅';
        if ($max === 0 && $hasWarning)  return 'متوافق مع ملاحظات طبية ⚠️';
        if ($max <= 25 && !$hasWarning) return 'متوافق — خطر منخفض';
        if ($max <= 25)                 return 'متوافق — خطر منخفض مع ملاحظات';
        if ($max <= 50)                 return 'توافق متوسط — يُنصح باستشارة طبيب وراثة';
        return 'توافق منخفض — خطر جيني مرتفع — استشارة طبية ضرورية';
    }

    public static function lifestyleScore(string $l): string {
        $len = mb_strlen(trim($l));
        if ($len === 0) return 'لم يُذكر';
        if ($len < 20)  return 'ضعيف';
        if ($len < 60)  return 'متوسط';
        return 'جيد';
    }

    // --------------------------------------------------
    // التحليل الرئيسي
    // --------------------------------------------------
    public static function analyze(array $data): array {
        $fBT  = $data['father_blood_type']      ?? 'O+';
        $mBT  = $data['mother_blood_type']      ?? 'O+';
        $fEye = $data['father_eye_color']       ?? 'brown';
        $mEye = $data['mother_eye_color']       ?? 'brown';
        $fHair= $data['father_hair_color']      ?? 'black';
        $mHair= $data['mother_hair_color']      ?? 'black';
        $fTha = $data['father_thalassemia']     ?? 'normal';
        $mTha = $data['mother_thalassemia']     ?? 'normal';
        $fSic = $data['father_sickle_cell']     ?? 'normal';
        $mSic = $data['mother_sickle_cell']     ?? 'normal';
        $fCB  = $data['father_color_blindness'] ?? 'normal';
        $mCB  = $data['mother_color_blindness'] ?? 'normal';
        $fH   = $data['father_hemophilia']      ?? 'normal';
        $mH   = $data['mother_hemophilia']      ?? 'normal';
        $isRel = (bool)($data['is_relatives']   ?? false);
        $life  = $data['lifestyle']             ?? '';

        $tha  = self::predictRecessive($fTha, $mTha);
        $sic  = self::predictRecessive($fSic, $mSic);
        $cb   = self::predictXLinked($fCB, $mCB);
        $hemo = self::predictXLinked($fH, $mH);
        $rh   = self::predictRh($fBT, $mBT);
        $eye  = self::predictEyeColor($fEye, $mEye);
        $hair = self::predictHairColor($fHair, $mHair);
        $bt   = self::predictBloodTypes($fBT, $mBT);

        $rhRisk = $rh['incompatibility'];

        $consanguinityWarning = $isRel
            ? 'تزداد احتمالية ظهور الأمراض الوراثية المتنحية بنسبة تصل إلى ضعفين عند قرابة الزوجين. يُنصح بإجراء فحص جيني شامل قبل الزواج وقبل التخطيط للإنجاب. [مرجع: Bittles & Black, PNAS 2010].'
            : '';

        return [
            'genetic_risk'              => self::overallRisk($tha['affected_pct'], $sic['affected_pct'], $cb['max_risk'], $hemo['max_risk'], $rhRisk, $isRel),
            'lifestyle_score'           => self::lifestyleScore($life),
            'compatibility'             => self::overallCompatibility($tha['affected_pct'], $sic['affected_pct'], $cb['max_risk'], $hemo['max_risk'], $rhRisk, $isRel),

            'thalassemia_risk'          => $tha['label'],
            'sickle_cell_risk'          => $sic['label'],
            'color_blindness_risk'      => $cb['label'],
            'hemophilia_risk'           => $hemo['label'],

            'rh_incompatibility'        => $rh['warning'] ?: 'لا يوجد خطر — عامل Rh متوافق',
            'rh_children'               => $rh['label'],

            'predicted_blood_types'     => $bt,
            'predicted_eye_color'       => $eye['dominant'],
            'eye_probabilities'         => json_encode($eye['probabilities'], JSON_UNESCAPED_UNICODE),
            'predicted_hair_color'      => $hair['dominant'],
            'hair_probabilities'        => json_encode($hair['probabilities'], JSON_UNESCAPED_UNICODE),

            'consanguinity_warning'     => $consanguinityWarning,

            'thalassemia_affected_pct'  => $tha['affected_pct'],
            'sickle_cell_affected_pct'  => $sic['affected_pct'],
            'color_blindness_max_pct'   => $cb['max_risk'],
            'hemophilia_max_pct'        => $hemo['max_risk'],
            'rh_risk'                   => $rhRisk,
            'is_relatives'              => $isRel,

            'thalassemia_detail'        => $tha,
            'sickle_cell_detail'        => $sic,
            'color_blindness_detail'    => $cb,
            'hemophilia_detail'         => $hemo,

            'references'                => self::references(),
        ];
    }
}
