<?php

/**
 * Controller Students.
 *
 * Controller yang mengelola proses pemilihan Kelompok Peminatan
 *
 * @package  app
 * @extends  Controller_Template
 */

class Controller_Students extends Controller_Template
{
    /**
     * Halaman daftar siswa
     *
     * @access  public
     * @return  object
     */
    public function action_index()
    {
        $this->template->title = 'Daftar Calon PDB';
        $this->template->content = ViewModel::forge('students/index');
    }

    /**
     * Halaman daftar siswa berdasarkan Kelompok Peminatan
     *
     * @access  public
     * @return  object
     */
    public function action_group($group = null)
    {
        if ( ! $students = Model_Student::find('all', array('related' => array('result'), 'where' => array(array('suggestion', $group)))) )
        {
            Session::set_flash('danger', 'Maaf, kami tidak dapat menemukan daftar Kelompok Peminatan '.$group);
            return Response::redirect('students');
        }

        $this->template->title = 'Kelompok Peminatan '.$group;
        $this->template->content = View::forge('students/group', array('students' => $students));
    }

    /**
     * Halaman tambahkan siswa baru
     *
     * @access  public
     * @return  object
     */
    public function action_create()
    {
        if (Input::method() == 'POST')
        {
            $validator = new StudentValidator();
            
            if ($validator->validate(Input::post()))
            {
                $profileMatching = new Model_ProfileMatching();
                $data = $validator->getValidatedData();
                
                $nilai = array(
                    'raport_pai' => round($data['raport_pai']),
                    'raport_bin' => round($data['raport_bin']),
                    'raport_big' => round($data['raport_big']),
                    'raport_mtk' => round($data['raport_mtk']),
                    'raport_ipa' => round($data['raport_ipa']),
                    'raport_ips' => round($data['raport_ips']),
                    'un_bin' => round($data['un_bin']),
                    'un_big' => round($data['un_big']),
                    'un_mtk' => round($data['un_mtk']),
                    'un_ipa' => round($data['un_ipa']),
                    'tpa' => round($data['tpa'] / 10),
                    'bta' => round($data['bta'] / 10),
                    'iq' => Model_ProfileMatching::convertIqScore($data['iq']),
                );

                $hasil_1 = $profileMatching->calculate(Input::post('group_1'), $nilai);
                $hasil_2 = $profileMatching->calculate(Input::post('group_2'), $nilai);

                $student = new Model_Student(array(
                    'name' => $data['name'],
                    'group_1' => Input::post('group_1'),
                    'group_2' => Input::post('group_2'),
                    'suggestion' => $hasil_1['total'] >= $hasil_2['total'] ? Input::post('group_1') : Input::post('group_2'),
                ));

                $student->score = new Model_Score($data);

                $student->result = new Model_Result(array(
                    'raport_1' => $hasil_1['raport'],
                    'un_1' => $hasil_1['un'],
                    'umum_1' => $hasil_1['umum'],
                    'total_1' => $hasil_1['total'],
                    'raport_2' => $hasil_2['raport'],
                    'un_2' => $hasil_2['un'],
                    'umum_2' => $hasil_2['umum'],
                    'total_2' => $hasil_2['total'],
                ));

                if ($student->save())
                {
                    Session::set_flash('success', 'Telah menambahkan siswa #'.$student->id);
                }
                else
                {
                    Session::set_flash('danger', 'Gagal menambahkan siswa');
                }

                Response::redirect('students/create');
            }
            else
            {
                $this->template->messages = $validator->getErrors();
            }
        }

        $this->template->title = 'Tambah Siswa';
        $this->template->content = View::forge('students/create', array('group' => array('AGAMA' => 'AGAMA', 'MIA' => 'MIA', 'IIS' => 'IIS')));
    }

    /**
     * Halaman detail siswa
     *
     * @access  public
     * @return  object
     */
    public function action_detail($id = null)
    {
        if ( ! $student = Model_Student::find($id, array('related' => array('score', 'result'))) )
        {
            Session::set_flash('danger', 'Maaf, kami tidak dapat menemukan siswa #'.$id);
            return Response::redirect('students');
        }

        $this->template->title = $student->name;
        $this->template->content = View::forge('students/detail', array('student' => $student));
    }

    /**
     * Sunting dan perbarui data siswa
     *
     * @access  public
     * @return  object
     */
    public function action_edit($id = null)
    {
        if ( ! $student = Model_Student::find($id, array('related' => array('score', 'result'))) )
        {
            Session::set_flash('danger', 'Maaf, kami tidak dapat menemukan siswa #'.$id);
            return Response::redirect('students');
        }

        $validator = new StudentValidator();

        if ($validator->validate(Input::post()))
        {
            $profileMatching = new Model_ProfileMatching();
            $data = $validator->getValidatedData();
            
            $nilai = array(
                'raport_pai' => round($data['raport_pai']),
                'raport_bin' => round($data['raport_bin']),
                'raport_big' => round($data['raport_big']),
                'raport_mtk' => round($data['raport_mtk']),
                'raport_ipa' => round($data['raport_ipa']),
                'raport_ips' => round($data['raport_ips']),
                'un_bin' => round($data['un_bin']),
                'un_big' => round($data['un_big']),
                'un_mtk' => round($data['un_mtk']),
                'un_ipa' => round($data['un_ipa']),
                'tpa' => round($data['tpa'] / 10),
                'bta' => round($data['bta'] / 10),
                'iq' => Model_ProfileMatching::convertIqScore($data['iq']),
            );

            $hasil_1 = $profileMatching->calculate(Input::post('group_1'), $nilai);
            $hasil_2 = $profileMatching->calculate(Input::post('group_2'), $nilai);

            $student->name = $data['name'];
            $student->group_1 = Input::post('group_1');
            $student->group_2 = Input::post('group_2');
            $student->suggestion = $hasil_1['total'] >= $hasil_2['total'] ? Input::post('group_1') : Input::post('group_2');

            $student->score->raport_pai = $data['raport_pai'];
            $student->score->raport_bin = $data['raport_bin'];
            $student->score->raport_big = $data['raport_big'];
            $student->score->raport_mtk = $data['raport_mtk'];
            $student->score->raport_ipa = $data['raport_ipa'];
            $student->score->raport_ips = $data['raport_ips'];
            $student->score->un_bin = $data['un_bin'];
            $student->score->un_big = $data['un_big'];
            $student->score->un_mtk = $data['un_mtk'];
            $student->score->un_ipa = $data['un_ipa'];
            $student->score->tpa = $data['tpa'];
            $student->score->bta = $data['bta'];
            $student->score->iq = $data['iq'];

            $student->result->raport_1 = $hasil_1['raport'];
            $student->result->un_1 = $hasil_1['un'];
            $student->result->umum_1 = $hasil_1['umum'];
            $student->result->total_1 = $hasil_1['total'];
            $student->result->raport_2 = $hasil_2['raport'];
            $student->result->un_2 = $hasil_2['un'];
            $student->result->umum_2 = $hasil_2['umum'];
            $student->result->total_2 = $hasil_2['total'];

            if ($student->save())
            {
                Session::set_flash('success', 'Perubahan data siswa #'.$student->id.' telah disimpan.');
            }
            else
            {
                Session::set_flash('danger', 'Gagal menyimpan perubahan data siswa');
            }

            Response::redirect('students');
        }
        else
        {
            $this->template->messages = $validator->getErrors();
        }

        $this->template->title = $student->name.' | Sunting';
        $this->template->content = View::forge('students/edit', array(
            'student' => $student,
            'group' => array('AGAMA' => 'AGAMA', 'MIA' => 'MIA', 'IIS' => 'IIS')
        ));
    }

    /**
     * Hapus data siswa
     *
     * @access  public
     * @return  object
     */
    public function action_delete($id = null)
    {
        if ( ! $student = Model_Student::find($id) )
        {
            Session::set_flash('danger', 'Maaf, kami tidak dapat menemukan siswa #'.$id);
            return Response::redirect('students');
        }

        $score = DB::delete('scores')->where('student_id', $id)->execute();
        $result = DB::delete('results')->where('student_id', $id)->execute();

        if ($student->delete() and $score and $result)
        {
            Session::set_flash('success', 'Telah menghapus siswa #'.$id);
        }
        else
        {
            Session::set_flash('danger', 'Gagal menghapus siswa #'.$id);
        }

        Response::redirect('students');
    }
}
