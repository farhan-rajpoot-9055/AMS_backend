<?php

namespace App\Traits;

trait ElasticsearchRawTrait
{
    /**
     * Search Ids
     *
     * @param $query
     * @return \Illuminate\Support\Collection
     */
    public static function searchIds($query)
    {
        $path = $_SERVER["REQUEST_URI"];
        $pre_path = explode('?', $path);
        //dd($pre_path);
        $final_path = str_replace('/api/v1/', '', $pre_path[0]);
        //dd('ssss-->'.$final_path);
        //dd($query);
        $query = str_replace("&", " ", $query);
        if($final_path !== 'items'){
            $query = str_replace(".", " ", $query);
        }
        $query = str_replace("/", " ", $query);
        //dd($query);
        $queryTemp = explode('-', strtolower($query));
        if(count($queryTemp) >= 1){
          $count = 0;
          foreach($queryTemp as $queryT){
            if($count == 0){
              $query = $queryT;
            }else{
              $query = $query." AND ". $queryT;
            }
            $count++;
          }
        }
        //dd($query);
        //$regex = "/[\\+\\-\\=\\&\\|\\!\\(\\)\\{\\}\\[\\]\\^\\\"\\~\\*\\<\\>\\?\\:\\ \\\\\\/]/";
        $regex = "/[\\+\\=\\&\\|\\!\\(\\)\\{\\}\\[\\]\\^\\\"\\~\\*\\<\\>\\?\\:\\\\\\/]/";
        $query = preg_replace($regex, addslashes('\\$0'), $query);
        //dd($query);
        $results = get_called_class()::searchRaw([
            'query' => [
                'bool' => [
                    'must' => [
                        [
                          'query_string' => [
                              'query' => "*{$query}*",
                              //'query' => "*\"{$query}\"*",
                              //'type' => "phrase",
                              //"analyze_wildcard" => true,
                              'default_operator' => "AND",
                              //'analyzer'=>"keyword",
                              'fuzziness' => 0,
                              //'fuzzy_transpositions' => false,
                              'phrase_slop' => 0,
                              //"auto_generate_synonyms_phrase_query" => false,
                          ]
                        ]
                    ],
                    'filter' => [
                        'term' => [
                            'organization_id' => request()->get('_current_user')->current_organization_id
                        ]
                    ]
                ]
            ],
            "size" => 1000
        ]);
        //dd(count($results));
        //dd($results);
        return collect($results['hits']['hits'])->pluck('_id')->values();
    }
}