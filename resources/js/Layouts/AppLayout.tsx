import { Head } from '@inertiajs/react'
import { PropsWithChildren } from 'react'
import { ToastContainer, toast } from 'react-toastify'
import { useEffect } from 'react'
import { usePage } from '@inertiajs/react'


type Props = PropsWithChildren<{
    title: string
}>

export default function AppLayout({title, children}: Props) {

    const { flash } = usePage().props

    useEffect(() => {
        if(flash.success) {
            toast.success(flash.success)
        }
        if(flash.error) {
            toast.error(flash.error)
        }
    }, [flash])

  return (
    <>
        <Head title={title} />

        {children}

        <ToastContainer />
    </>
  )
}
